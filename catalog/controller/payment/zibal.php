<?php
namespace Opencart\Catalog\Controller\Extension\Zibal\Payment;

class Zibal extends \Opencart\System\Engine\Controller {

    public function index(): string {
        $this->load->language('extension/zibal/payment/zibal');

        $data['button_confirm'] = $this->language->get('button_confirm');

        return $this->load->view('extension/zibal/payment/zibal', $data);
    }

    public function confirm(): void {
        $this->load->language('extension/zibal/payment/zibal');
        $this->load->model('checkout/order');

        $json = [];

        $order_id = $this->session->data['order_id'] ?? 0;
        $order_info = $this->model_checkout_order->getOrder($order_id);

        if (!$order_info) {
            $json['error'] = 'سفارش پیدا نشد';
            $this->respond($json);
            return;
        }

        $merchant = $this->config->get('payment_zibal_pin');
        if (!$merchant) {
            $json['error'] = 'مرچنت تنظیم نشده';
            $this->respond($json);
            return;
        }
        
        $check_mobile_with_card =
            ((int)$this->config->get('payment_zibal_check_mobile_with_card') === 1) ? true : false;



        $amount = $this->correctAmount($order_info);
        if ($amount < 1000) {
            $json['error'] = 'مبلغ نامعتبر است';
            $this->respond($json);
            return;
        }

        $callback = $this->config->get('payment_zibal_callback_url');
        if (strpos($callback, 'order_id=') === false) {
            $callback .= (strpos($callback, '?') ? '&' : '?') . 'order_id=' . $order_id;
        }
        
        file_put_contents(
    DIR_STORAGE . 'logs/zibal.log',
    'check_mobile_with_card = ' .
    var_export($this->config->get('payment_zibal_check_mobile_with_card'), true) .
    PHP_EOL,
    FILE_APPEND
);


        $params = [
            'merchant' => $merchant,
            'amount' => $amount,
            'callbackUrl' => $callback,
            'description' => 'Order #' . $order_id,
            'orderId' => 'ZBL-' . $order_id,
            'mobile' => $order_info['telephone'],
            'checkMobileWithCard' => $check_mobile_with_card,
        ];

        $response = $this->sendWithFallback('/request/lazy', $params);

        if (!$response || !isset($response['result'])) {
            $json['error'] = 'خطا در اتصال به درگاه';
        } elseif ($response['result'] == 100 && isset($response['trackId'])) {
            $json['success'] = $response['_gateway'] . '/start/' . $response['trackId'];
        } else {
            $json['error'] = $response['message'] ?? 'خطای درگاه';
        }

        $this->respond($json);
    }

    public function callback() {
        $this->load->language('extension/zibal/payment/zibal');
        $this->load->model('checkout/order');

        $order_id = $this->request->get['order_id'] ?? 0;
        $trackId  = $this->request->get['trackId'] ?? null;

        $order_info = $this->model_checkout_order->getOrder($order_id);

        if (!$order_info || !$trackId) {
            $this->response->redirect($this->url->link('checkout/cart'));
            return;
        }

        $amount = $this->correctAmount($order_info);
        $verify = $this->sendWithFallback('/verify', [
            'merchant' => $this->config->get('payment_zibal_pin'),
            'trackId'  => $trackId,
            'amount'   => $amount
        ]);

        if ($verify && isset($verify['result']) && $verify['result'] == 100) {
            $this->model_checkout_order->addHistory(
                $order_id,
                $this->config->get('payment_zibal_order_status_id') ?: 2,
                'Ref: ' . ($verify['refNumber'] ?? ''),
                true
            );
            $this->response->redirect($this->url->link('checkout/success'));
        } else {
            $this->response->redirect($this->url->link('checkout/cart'));
        }
    }

    /* ================= HELPERS ================= */

    private function sendWithFallback(string $endpoint, array $data) {
        $gateways = [
            'https://gateway.zibal.ir', // عمداً خراب برای تست
            'https://gateway.zibal.io'
        ];

        foreach ($gateways as $gateway) {
            $ch = curl_init($gateway . $endpoint);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($data),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_CONNECTTIMEOUT => 10,
            ]);

            $result = curl_exec($ch);
            $error  = curl_error($ch);
            $code   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($result !== false && !$error && $code === 200) {
                $decoded = json_decode($result, true);
                if (is_array($decoded)) {
                    $decoded['_gateway'] = $gateway;
                    return $decoded;
                }
            }
        }

        return false;
    }

    private function correctAmount(array $order): int {
        $amount = (float)str_replace(',', '', $order['total']);
        if (strtoupper($order['currency_code']) !== 'IRR') {
            $amount *= 10;
        }
        return (int)round($amount);
    }

    private function respond(array $json): void {
        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }
}
