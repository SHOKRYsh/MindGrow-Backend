<?php

namespace Modules\Auth\Services;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappService
{
    public function sendOTPViaWhatsApp($phone, $otp)
    {
        $authKey = config('services.msg91.auth_key');
        $namespace = config('services.msg91.whatsapp_namespace');
        $integrated_number = config('services.msg91.integrated_number');
        $template_name = config('services.msg91.template_name');
        $payload = [
            'integrated_number' =>$integrated_number,
            'content_type' => 'template',
            'payload' => [
                'messaging_product' => 'whatsapp',
                'type' => 'template',
                'template' => [
                    'name' => $template_name,
                    'language' => [
                        'code' => 'en',
                        'policy' => 'deterministic'
                    ],
                    'namespace' => $namespace,
                    'to_and_components' => [
                        [
                            'to' => [
                               $phone
                            ],
                            'components' => [
                                'body_1' => [
                                    'type' => 'text',
                                    'value' => $otp
                                ],
                                'button_1' => [
                                    'subtype' => 'url',
                                    'type' => 'text',
                                    'value' => $otp
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $response = Http::withHeaders([
            'accept' => 'application/json',
            'authkey' => $authKey,
            'Content-Type' => 'application/json',
        ])->post('https://control.msg91.com/api/v5/whatsapp/whatsapp-outbound-message/bulk/', $payload);

        if ($response->successful()) {
            return true;
        }

        return false;
    }
    
    public function sendMSGViaWhatsApp($phone, $message)
    {
        $authKey = config('services.msg91.auth_key');
        $namespace = config('services.msg91.whatsapp_message_namespace');
        $integrated_number = config('services.msg91.integrated_number');
        $template_name = config('services.msg91.template_message_name');

        $payload = [
            'integrated_number' => $integrated_number,
            'content_type' => 'template',
            'payload' => [
                'messaging_product' => 'whatsapp',
                'type' => 'template',
                'template' => [
                    'name' => $template_name,
                    'language' => [
                        'code' => 'ar',
                        'policy' => 'deterministic'
                    ],
                    'namespace' => $namespace,
                    'to_and_components' => [
                        [
                            'to' => [
                               $phone
                            ],
                            'components' => [
                                    'body_1' => [
                                        'type' => 'text',
                                        'value' => $message
                                    ]                                
                                ]
                        ]
                    ]
                ]
            ]
        ];

        $response = Http::withHeaders([
            'accept' => 'application/json',
            'authkey' => $authKey,
            'Content-Type' => 'application/json',
        ])->post('https://control.msg91.com/api/v5/whatsapp/whatsapp-outbound-message/bulk/', $payload);

        if ($response->successful()) {
            return true;
        }

        Log::error('WhatsApp message failed', ['response' => $response->body()]);

        return false;
    }

}
