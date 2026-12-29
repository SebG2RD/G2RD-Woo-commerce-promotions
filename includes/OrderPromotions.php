<?php
namespace G2RD\Promotions;
if (!defined('ABSPATH')) { exit; }
/**
 * Manual orders: the shop manager applies any campaign (whatever its status, dates or targeted profile)
 * to one line or to the whole order. Label, category, product, exclusion and on-sale rules still apply.
 */
final class OrderPromotions {
    private const CAP='manage_woocommerce';
    private const NONCE='g2rd_promo_order';
    private Repository $repo; private Pricing $pricing; private Orders $orders;
    public function __construct(Repository $repo,Pricing $pricing,Orders $orders) {$this->repo=$repo;$this->pricing=$pricing;$this->orders=$orders;}
    public function register(): void {
        add_action('woocommerce_after_order_itemmeta',[$this,'line_control'],10,3);
        add_action('woocommerce_order_item_add_action_buttons',[$this,'bulk_control']);
        add_action('admin_enqueue_scripts',[$this,'assets']);
        add_action('wp_ajax_g2rd_promo_order',[$this,'ajax']);
    }
    public function assets(): void {
        $screen=get_current_screen();
        if(!$screen || !in_array($screen->id,['shop_order','woocommerce_page_wc-orders'],true) || !current_user_can(self::CAP)) return;
        wp_enqueue_script('g2rd-promotions-order',plugins_url('assets/admin-order.js',G2RD_PROMO_FILE),['jquery'],G2RD_PROMO_VERSION,true);
        wp_localize_script('g2rd-promotions-order','G2RDPromoOrder',['nonce'=>wp_create_nonce(self::NONCE),'error'=>'Impossible d’appliquer la promotion.','choose'=>'Choisis d’abord une promotion.']);
    }
    public function line_control($item_id,$item,$product): void {
        if(!$item instanceof \WC_Order_Item_Product || !$product || !current_user_can(self::CAP)) return;
        $order=$item->get_order(); if(!$order || !$order->is_editable()) return;
        $applied=$item->get_meta(Orders::META,true);
        $this->control((int)$item_id,'Promotion pour '.$item->get_name(),'Appliquer',is_array($applied)?(int)($applied['id']??0):0);
    }
    public function bulk_control($order): void {
        if($order instanceof \WC_Order && $order->is_editable() && current_user_can(self::CAP)) $this->control(0,'Promotion pour tous les articles','Appliquer à tous');
    }
    private function control(int $item_id,string $label,string $button,int $selected=0): void {
        $campaigns=$this->repo->all(); if(!$campaigns) return;
        $status=['draft'=>'brouillon','scheduled'=>'programmée','active'=>'active','expired'=>'expirée'];
        echo '<span class="g2rd-promo-order" data-item="'.esc_attr((string)$item_id).'"><select aria-label="'.esc_attr($label).'"><option value="">— Promotion G2RD —</option>';
        foreach($campaigns as $c) echo '<option value="'.esc_attr((string)$c['id']).'"'.($c['id']===$selected?' selected':'').'>'.esc_html($c['name'].' ('.$status[Rules::status($c,time())].')').'</option>';
        echo '<option value="0">Retirer la promotion (prix normal)</option></select> <button type="button" class="button">'.esc_html($button).'</button></span>';
    }
    public function ajax(): void {
        check_ajax_referer(self::NONCE,'nonce');
        if(!current_user_can(self::CAP)) wp_send_json_error(['message'=>'Accès refusé.'],403);
        $p=wp_unslash($_POST);
        $order=wc_get_order(absint($p['order_id']??0));
        if(!$order instanceof \WC_Order) wp_send_json_error(['message'=>'Commande introuvable.'],404);
        // Customer and address as currently typed in the form, possibly not saved yet.
        $customer=isset($p['customer'])?absint($p['customer']):(int)$order->get_customer_id();
        $location=[]; foreach(['country','state','postcode','city'] as $k) if(!empty($p[$k]) && is_string($p[$k])) $location[$k]=sanitize_text_field($p[$k]);
        try {$message=$this->apply($order,absint($p['campaign']??0),absint($p['item_id']??0),$customer,$location);}
        catch(\RuntimeException $e) {wp_send_json_error(['message'=>$e->getMessage()],400);}
        wp_send_json_success(['message'=>$message]);
    }
    /** Campaign 0 removes a promotion; item 0 means every line. Always computed from the base price: safe to run again. */
    public function apply(\WC_Order $order,int $campaign_id,int $item_id,int $customer,array $location=[]): string {
        if(!$order->is_editable()) throw new \RuntimeException('Cette commande n’est plus modifiable. Repasse-la « En attente » pour changer les prix.');
        $campaign=null;
        if($campaign_id) {
            $campaign=$this->repo->get($campaign_id); if(!$campaign) throw new \RuntimeException('Campagne introuvable.');
            foreach($order->get_coupons() as $coupon) if((new \WC_Coupon($coupon->get_code()))->get_individual_use()) throw new \RuntimeException('Retire d’abord le code promo à usage individuel : il ne se cumule pas avec une promotion.');
        }
        $context=$this->pricing->context($customer);
        $changed=[]; $skipped=[];
        foreach($order->get_items('line_item') as $id=>$item) {
            if($item_id && (int)$id!==$item_id) continue;
            $p=$item->get_product(); $qty=(float)$item->get_quantity(); $q=null; $price=null;
            if($p && $qty>0 && $campaign) {
                // The explicit choice overrides status, dates and targeted profile.
                $q=$this->pricing->quote($p,$context,[array_merge($campaign,['enabled'=>true,'profiles'=>[$context['profile']]])],$campaign['start']);
                $price=$q['price']??null;
            } elseif($p && $qty>0 && is_array($item->get_meta(Orders::META,true))) {
                $price=$this->pricing->base($p,$context);
            }
            if($price===null) { $skipped[]=$item->get_name(); continue; }
            $net=wc_get_price_excluding_tax($p,['qty'=>$qty,'price'=>$price,'order'=>$order]);
            $item->set_subtotal($net); $item->set_total($net);
            foreach([Orders::META,'Promotion G2RD','Économie G2RD HT'] as $key) $item->delete_meta_data($key);
            $changed[]=[$item,$p,$q];
        }
        if($changed) {
            foreach($changed as [$item]) $item->save();
            if($order->get_coupons()) $order->recalculate_coupons();
            $order->calculate_taxes($location); $order->calculate_totals(false);
            foreach($changed as [$item,$p,$q]) {
                if(!$q) continue;
                $priced=clone $p; $priced->set_price(wc_format_decimal($q['price'],wc_get_price_decimals()));
                $this->orders->snapshot($item,['g2rd_promotion'=>$q,'data'=>$priced],$order,['order'=>$order]);
                $item->save();
            }
        }
        $message=sprintf('%s : %d article(s) mis à jour.',$campaign?'Promotion « '.$campaign['name'].' »':'Retrait de promotion',count($changed));
        if($skipped) $message.=' Inchangés (règles de la campagne, promotion absente ou prix manquant) : '.implode(', ',$skipped).'.';
        $order->add_order_note($message,0,true);
        return $message;
    }
}
