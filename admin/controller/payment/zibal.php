<?php
namespace Opencart\Admin\Controller\Extension\Zibal\Payment;
/**
 * Class Zibal
 *
 * @package Opencart\Admin\Controller\Extension\Zibal\Payment
 */
class Zibal extends \Opencart\System\Engine\Controller
{
    private $error = array();
    /**
     * @return void
     */
    public function index(): void
    {
        $this->load->language('extension/zibal/payment/zibal');

        $this->document->setTitle(strip_tags($this->language->get('heading_title')));

        $this->load->model('setting/setting');
        
        if ($this->request->server['REQUEST_METHOD'] == 'POST') {
            $this->request->post['payment_zibal_check_mobile_with_card'] =
                isset($this->request->post['payment_zibal_check_mobile_with_card'])
                    ? (int)$this->request->post['payment_zibal_check_mobile_with_card']
                    : 0;
        }

        if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
            $this->model_setting_setting->editSetting('payment_zibal', $this->request->post);

            $this->session->data['success'] = $this->language->get('text_success');

            $this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment', true));
        }

        if (isset($this->error['warning'])) {
            $data['error_warning'] = $this->error['warning'];
        } else {
            $data['error_warning'] = '';
        }

        if (isset($this->error['pin'])) {
            $data['error_pin'] = $this->error['pin'];
        } else {
            $data['error_pin'] = '';
        }

        if (isset($this->error['callback_url'])) {
            $data['error_callback_url'] = $this->error['callback_url'];
        } else {
            $data['error_callback_url'] = '';
        }

        $data['breadcrumbs'] = [];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_extension'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment')
        ];

        $data['breadcrumbs'][] = [
            'text' => strip_tags($this->language->get('heading_title')),
            'href' => $this->url->link('extension/zibal/payment/zibal', 'user_token=' . $this->session->data['user_token'])
        ];

        $data['save'] = $this->url->link('extension/zibal/payment/zibal', 'user_token=' . $this->session->data['user_token']);
        $data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment');

        // لود کردن زبان عمومی برای دکمه‌ها و متغیرهای مشترک
        $this->load->language('common/common');
        
        // اضافه کردن همه متغیرهای زبان مورد نیاز
        $data['heading_title'] = $this->language->get('heading_title');
        $data['text_edit'] = $this->language->get('text_edit');
        $data['text_support'] = $this->language->get('text_support');
        $data['text_support_title'] = $this->language->get('text_support_title');
        $data['entry_pin'] = $this->language->get('entry_pin');
        $data['entry_callback_url'] = $this->language->get('entry_callback_url');
        $data['entry_order_status'] = $this->language->get('entry_order_status');
        $data['entry_status'] = $this->language->get('entry_status');
        $data['entry_sort_order'] = $this->language->get('entry_sort_order');
        $data['entry_check_mobile_with_card'] = $this->language->get('entry_check_mobile_with_card');
        $data['entry_fallback_server'] = $this->language->get('entry_fallback_server');
        $data['text_fallback_help'] = $this->language->get('text_fallback_help');
        $data['help_pin'] = $this->language->get('help_pin');
        $data['help_callback_url'] = $this->language->get('help_callback_url');
        $data['help_order_status'] = $this->language->get('help_order_status');
        $data['help_status'] = $this->language->get('help_status');
        $data['help_sort_order'] = $this->language->get('help_sort_order');
        $data['help_check_mobile_with_card'] = $this->language->get('help_check_mobile_with_card');
        $data['text_zibal'] = $this->language->get('text_zibal');
        $data['button_save'] = $this->language->get('button_save');
        $data['button_back'] = $this->language->get('button_back');
        $data['text_enabled'] = $this->language->get('text_enabled');
        $data['text_disabled'] = $this->language->get('text_disabled');

        $data['payment_zibal_order_status_id'] = $this->config->get('payment_zibal_order_status_id');

        if (isset($this->request->post['payment_zibal_pin'])) {
            $data['payment_zibal_pin'] = $this->request->post['payment_zibal_pin'];
        } else {
            $data['payment_zibal_pin'] = $this->config->get('payment_zibal_pin');
        }

        if (isset($this->request->post['payment_zibal_callback_url'])) {
            $data['payment_zibal_callback_url'] = $this->request->post['payment_zibal_callback_url'];
        } else {
            $data['payment_zibal_callback_url'] = $this->config->get('payment_zibal_callback_url');
        }

        $this->load->model('localisation/order_status');

        $data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

        $data['payment_zibal_geo_zone_id'] = $this->config->get('payment_zibal_geo_zone_id');

        $this->load->model('localisation/geo_zone');

        $data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

        $data['payment_zibal_status'] = $this->config->get('payment_zibal_status');
        $data['payment_zibal_sort_order'] = $this->config->get('payment_zibal_sort_order');
        
        if (isset($this->request->post['payment_zibal_check_mobile_with_card'])) {
            $data['payment_zibal_check_mobile_with_card'] = (int)$this->request->post['payment_zibal_check_mobile_with_card'];
        } else {
            $data['payment_zibal_check_mobile_with_card'] = (int)$this->config->get('payment_zibal_check_mobile_with_card');
        }


        if (isset($this->request->post['payment_zibal_fallback_server'])) {
            $data['payment_zibal_fallback_server'] = $this->request->post['payment_zibal_fallback_server'];
        } else {
            $data['payment_zibal_fallback_server'] = $this->config->get('payment_zibal_fallback_server');
        }

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/zibal/payment/zibal', $data));
    }

    protected function validate()
    {
        if (!$this->user->hasPermission('modify', 'extension/zibal/payment/zibal')) {
            $this->error['warning'] = $this->language->get('error_permission');
        }

    if (empty($this->request->post['payment_zibal_pin'])) {
        $this->error['pin'] = $this->language->get('error_pin');
    }
    
    if (empty($this->request->post['payment_zibal_callback_url'])) {
        $this->error['callback_url'] = $this->language->get('error_callback_url');
    }


        return !$this->error;
    }
}
