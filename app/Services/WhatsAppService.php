<?php

namespace App\Services;

use App\Enums\WhatsAppEvent;
use App\Models\ServiceJob;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Firebase\JWT\JWT;
class WhatsAppService
{private string $applicationId;
private string $privateKey;
private string $from;
private string $url;
private string $supportNumber;
private bool $verifySsl;
private ?string $caBundle;

public function __construct()
{
    $this->applicationId = trim((string) config('services.vonage.application_id', ''));
    $this->privateKey = (string) base64_decode((string) config('services.vonage.private_key_base64', ''));
    $this->from = ltrim(trim((string) config('services.vonage.from', '')), '+');
    $this->url = trim((string) config('services.vonage.url', ''));
    $this->supportNumber = config('services.whatsapp.support_number', '07704330005');
    $this->verifySsl = (bool) config('services.whatsapp.verify_ssl', true);
    $caBundle = trim((string) config('services.whatsapp.ca_bundle', ''));
    $this->caBundle = $caBundle !== '' ? $caBundle : null;
}

public function configDiagnostics(): array
{
    $missing = [];
    if ($this->applicationId === '') $missing[] = 'VONAGE_APPLICATION_ID';
    if ($this->privateKey === '') $missing[] = 'VONAGE_PRIVATE_KEY_BASE64';
    if ($this->from === '') $missing[] = 'VONAGE_WHATSAPP_FROM';
    if ($this->url === '') $missing[] = 'VONAGE_MESSAGES_URL';

    return [
        'valid' => empty($missing),
        'hint' => empty($missing) ? null : 'Missing: '.implode(', ', $missing),
    ];
}

public function isConfigured(): bool
{
    return $this->configDiagnostics()['valid'];
}

public function jwt(): string
{
    $now = time();

    return JWT::encode([
        'application_id' => $this->applicationId,
        'iat' => $now,
        'exp' => $now + 900,
        'jti' => bin2hex(random_bytes(16)),
    ], $this->privateKey, 'RS256');
}

       public function sendJobCreatedMessage(ServiceJob $job): bool
    {
        if (! $this->isConfigured() || ! $job->customer_phone) {
            return false;
        }

        $issue = trim(preg_replace('/\s+/', ' ', (string) $job->issue)) ?: '-';

        if (config('services.whatsapp.job_created_template')) {
            return $this->sendTemplate(
                $job->customer_phone,
                (string) config('services.whatsapp.job_created_template'),
                (string) config('services.whatsapp.job_created_language', 'ar'),
                [
                    $this->safeCustomerName($job->customer_name),
                    (string) $job->job_code,
                    $this->safeDeviceName($job->tv_model),
                    $issue,
                    $this->buildTrackingUrl($job),
                ]
            );
        }

        $message = implode("\n", [
            "سڵاو {$this->safeCustomerName($job->customer_name)}،",
            '',
            'کارەکە ئێستا لە دۆخی چاوەڕوانیدایە',
            "ژمارەی کار: {$job->job_code}",
            "ئامێر: {$this->safeDeviceName($job->tv_model)}",
            "کێشە: {$issue}",
            '',
            "بۆ بەدواداچوون: {$this->buildTrackingUrl($job)}",
            '',
            "مرحبا {$this->safeCustomerName($job->customer_name)}،",
            'طلبكم الآن في حالة الانتظار.',
            "رقم الطلب: {$job->job_code}",
            "الجهاز: {$this->safeDeviceName($job->tv_model)}",
            "المشكلة: {$issue}",
            "للمتابعة: {$this->buildTrackingUrl($job)}",
            '',
            'شكراً لثقتكم بمركز نوزان.',
        ]);

        return $this->sendMessage($job->customer_phone, $message, WhatsAppEvent::JOB_CREATED->templateName());
    }

        private function sendViaStanding(string $phoneNumber, string $messageBody, string $templateName): bool
    {
        $token = trim((string) config('services.standing.token', ''));
        $url = trim((string) config('services.standing.url', ''));

        if ($token === '' || $url === '') {
            Log::warning('Standing: token or url is not configured', ['template' => $templateName]);

            return false;
        }

        try {
            $recipient = ltrim($this->formatPhoneNumber($phoneNumber), '+');

            $response = Http::withToken($token)
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post($url, [
                    'recipient' => $recipient,
                    'sender_id' => config('services.standing.sender_id'),
                    'type' => config('services.standing.type', 'whatsapp'),
                    'message' => $messageBody,
                    'lang' => 'en',
                ]);

            if (! $response->successful()) {
                Log::error('Standing message send failed', [
                    'phone' => $recipient,
                    'template' => $templateName,
                    'status' => $response->status(),
                    'response' => $response->body(),
                ]);

                return false;
            }

            Log::info('Standing message sent', [
                'phone' => $recipient,
                'template' => $templateName,
                'response' => $response->json(),
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::error('Standing message send failed', [
                'error' => $e->getMessage(),
                'template' => $templateName,
            ]);

            return false;
        }
    }

    public function sendBookingSubmittedMessage(string $customerPhone, ?string $customerName = null): bool
    {
        Log::warning('WhatsApp: Skipping message - service not configured');
        if (! $this->isConfigured()) {
            Log::warning('WhatsApp: Skipping booking submitted message - service not configured', [
                'phone_number_id_present' => $this->phoneNumberId !== '',
                'access_token_present' => $this->accessToken !== '',
            ]);

            return false;
        }

        if (! $customerPhone) {
            Log::info('WhatsApp: Skipping booking submitted message - missing customer phone');

            return false;
        }

        $safeName = $this->safeCustomerName($customerName);

        $message = sprintf(
            "سڵاو %s،\n\nداواکاریەکەتان بە سەرکەوتوویی لە سەنتەری نۆزان بۆ چاککردنەوەی تەلەفزیۆن تۆمار کرا.\nتیمی ئێمە بە زووترین کات پەیوەندیتان پێوە دەکات بۆ تەواوکردنی وردەکارییەکان و دیاریکردنی کات.\n\nژمارەی سەنتەر: %s\n\nسوپاس بۆ هەڵبژاردنی سەنتەری نۆزان.\n\nمرحبا %s،\n\nتم تسجيل طلبكم بنجاح في مركز نوزان لصيانة أجهزة التلفزيون.\nسيقوم فريقنا بالتواصل معكم في أقرب وقت لاستكمال التفاصيل وتحديد الموعد المناسب.\n\nرقم المركز: %s\n\nشكراً لاختياركم مركز نوزان.",
            $safeName,
            $this->supportNumber,
            $safeName,
            $this->supportNumber,
        );

        return $this->sendMessage($customerPhone, $message, 'booking_submitted');
    }

    public function sendManualTestMessage(string $phoneNumber, ?string $customerName = null): bool
    {
        if (! $this->isConfigured()) {
            Log::warning('WhatsApp: Skipping manual test message - service not configured', [
                'phone_number_id_present' => $this->phoneNumberId !== '',
                'access_token_present' => $this->accessToken !== '',
            ]);

            return false;
        }

        if (! trim($phoneNumber)) {
            Log::info('WhatsApp: Skipping manual test message - missing phone number');

            return false;
        }

        $safeName = $this->safeCustomerName($customerName);

        $message = sprintf(
            "سڵاو %s،\n\nئەمە پەیامی تاقیکردنەوەی WhatsApp ـە لە سەنتەری نۆزان بۆ چاککردنەوەی تەلەفزیۆن.\nئەگەر ئەم پەیامە پێگەیشت، واتسئەپ بە دروستی کاردەکات.\n\nژمارەی سەنتەر: %s\n\nمرحبا %s،\n\nهذه رسالة اختبار واتساب من مركز نوزان لصيانة أجهزة التلفزيون.\nإذا وصلتكم هذه الرسالة فهذا يعني أن الإرسال يعمل بشكل صحيح.\n\nرقم المركز: %s",
            $safeName,
            $this->supportNumber,
            $safeName,
            $this->supportNumber,
        );

        return $this->sendMessage($phoneNumber, $message, 'admin_manual_test');
    }

    public function sendRepairStartedMessage(ServiceJob $job): bool
    {
        if (! $this->isConfigured() || ! $job->customer_phone) {
            return false;
        }

        $customerName = $this->safeCustomerName($job->customer_name);
        $deviceName = $this->safeDeviceName($job->tv_model);

        $message = sprintf(
            "سڵاو %s،\n\nکارکردن لەسەر چاككردنەوەی ئامێرەکەتان دەستی پێکرد.\n\nژمارەی جۆب: %s\nئامێر: %s\n\nئێمە ئاگاداریتان دەکەینەوە کاتێک چاككردنەوەکە تەواو بێت.\n\nمرحبا %s،\n\nبدأ العمل على إصلاح جهازكم.\n\nرقم الطلب: %s\nالجهاز: %s\n\nسنقوم بإخطاركم عند انتهاء الإصلاح.",
            $customerName,
            $job->job_code,
            $deviceName,
            $customerName,
            $job->job_code,
            $deviceName
        );

        return $this->sendMessage($job->customer_phone, $message, WhatsAppEvent::JOB_REPAIR_STARTED->templateName());
    }

    public function sendJobFinishedMessage(ServiceJob $job): bool
    {
        if (! $this->isConfigured() || ! $job->customer_phone) {
            return false;
        }

        $customerName = $this->safeCustomerName($job->customer_name);
        $deviceName = $this->safeDeviceName($job->tv_model);
        $price = (float) ($job->final_price_iqd ?? $job->estimated_price_iqd);
        $priceLabel = $this->formatIqdWithUsd($price);

        $message = sprintf(
            "سڵاو %s،\n\nخەبەری باش! چاككردنەوەی ئامێرەکەتان بە سەرکەوتوویی تەواو بوو.\n\nژمارەی جۆب: %s\nئامێر: %s\nنرخ: %s\n\nدەتوانن ئامێرەکەتان بهێنن.\n\nمرحبا %s،\n\nأخبار سارة! انتهى إصلاح جهازكم بنجاح.\n\nرقم الطلب: %s\nالجهاز: %s\nالسعر: %s\n\nيمكنكم استلام جهازكم الآن.",
            $customerName,
            $job->job_code,
            $deviceName,
            $priceLabel,
            $customerName,
            $job->job_code,
            $deviceName,
            $priceLabel
        );

        return $this->sendMessage($job->customer_phone, $message, WhatsAppEvent::JOB_FINISHED->templateName());
    }

    public function sendReadyForPickupMessage(ServiceJob $job): bool
    {
        if (! $this->isConfigured() || ! $job->customer_phone) {
            return false;
        }

        $customerName = $this->safeCustomerName($job->customer_name);
        $deviceName = $this->safeDeviceName($job->tv_model);
        $unpaidAmount = max(((float) ($job->final_price_iqd ?? $job->estimated_price_iqd ?? 0)) - ((float) ($job->payment_received_iqd ?? 0)), 0);
        $remainingLabel = $this->formatIqdWithUsd($unpaidAmount);

        $message = sprintf(
            "سڵاو %s،\n\nئامێرەکەتان ئامادەی وەرگرتنه.\n\nژمارەی جۆب: %s\nئامێر: %s\nماوەی دراو: %s\n\nتکایە بێن بۆ وەرگرتنی ئامێرەکەتان و تەواوکردنی پارەدان.\n\nمرحبا %s،\n\nجهازكم جاهز للاستلام.\n\nرقم الطلب: %s\nالجهاز: %s\nالمبلغ المتبقي: %s\n\nيرجى زيارتنا لاستلام جهازكم وإتمام الدفع.",
            $customerName,
            $job->job_code,
            $deviceName,
            $remainingLabel,
            $customerName,
            $job->job_code,
            $deviceName,
            $remainingLabel
        );

        return $this->sendMessage($job->customer_phone, $message, WhatsAppEvent::JOB_READY_FOR_PICKUP->templateName());
    }

    public function sendPaymentRecordedMessage(ServiceJob $job, int $amountIqd): bool
    {
        if (! $this->isConfigured() || ! $job->customer_phone) {
            return false;
        }

        $customerName = $this->safeCustomerName($job->customer_name);
        $unpaidAmount = max(((float) ($job->final_price_iqd ?? $job->estimated_price_iqd ?? 0)) - ((float) ($job->payment_received_iqd ?? 0)), 0);
        $paidAmountLabel = $this->formatIqdWithUsd((float) $amountIqd);
        $remainingLabel = $this->formatIqdWithUsd($unpaidAmount);

        $message = sprintf(
            "سڵاو %s،\n\nپارەدانی %s وەرگیرا.\n\nژمارەی جۆب: %s\nماوەی دراو: %s\n\nسوپاس!\n\nمرحبا %s،\n\nتم استلام دفعة بمبلغ %s.\n\nرقم الطلب: %s\nالمبلغ المتبقي: %s\n\nشكراً!",
            $customerName,
            $paidAmountLabel,
            $job->job_code,
            $remainingLabel,
            $customerName,
            $paidAmountLabel,
            $job->job_code,
            $remainingLabel
        );

        return $this->sendMessage($job->customer_phone, $message, WhatsAppEvent::PAYMENT_RECORDED->templateName());
    }

   private function sendMessage(string $phoneNumber, string $messageBody, string $templateName): bool
{
    return $this->post($phoneNumber, [
        'message_type' => 'text',
        'text' => $messageBody,
    ], $templateName);
}

private function sendTemplate(string $phoneNumber, string $template, string $language, array $params): bool
{
    return $this->post($phoneNumber, [
        'message_type' => 'template',
        'template' => ['name' => $template, 'parameters' => array_values($params)],
        'whatsapp' => ['policy' => 'deterministic', 'locale' => $language],
    ], $template);
}

private function post(string $phoneNumber, array $payload, string $label): bool
{
    if (! $this->isConfigured()) {
        Log::warning('WhatsApp (Vonage) not configured', ['template' => $label]);
        return false;
    }

    try {
        $to = ltrim($this->formatPhoneNumber($phoneNumber), '+');

        $response = Http::withToken($this->jwt())
            ->withOptions(['verify' => $this->caBundle ?? $this->verifySsl])
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post($this->url, array_merge([
                'channel' => 'whatsapp',
                'from' => $this->from,
                'to' => $to,
            ], $payload));

        if (! $response->successful()) {
            Log::error('Vonage WhatsApp send failed', [
                'phone' => $to,
                'template' => $label,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
            return false;
        }

        Log::info('Vonage WhatsApp sent', ['phone' => $to, 'template' => $label, 'response' => $response->json()]);
        return true;
    } catch (\Throwable $e) {
        Log::error('Vonage WhatsApp send failed', ['error' => $e->getMessage(), 'template' => $label]);
        return false;
    }
}
    private function formatIqdWithUsd(float $amountIqd): string
    {
        return sprintf('%s د.ع', number_format($amountIqd));
    }

    private function formatPhoneNumber(string $phone): string
    {
        // Remove common formatting characters
        $cleaned = preg_replace('/[^\d+]/', '', $phone);

        // If starts with +, keep it
        if (str_starts_with($cleaned, '+')) {
            return $cleaned;
        }

        // If starts with 964 (Iraq country code), add +
        if (str_starts_with($cleaned, '964')) {
            return '+'.$cleaned;
        }

        // If starts with 07 or 09, replace with +964 7 or +964 9
        if (str_starts_with($cleaned, '07') || str_starts_with($cleaned, '09')) {
            return '+964'.substr($cleaned, 1);
        }

        // Otherwise, assume Iraq and prefix with +964
        return '+964'.$cleaned;
    }

    private function buildTrackingUrl(ServiceJob $job): string
    {
        $baseUrl = rtrim((string) config('services.frontend.url', 'https://www.nozan-service.com'), '/');
        $jobCode = rawurlencode((string) $job->job_code);
        $token = rawurlencode($job->trackingToken());

        return sprintf('%s/track/%s?token=%s', $baseUrl, $jobCode, $token);
    }

    private function safeCustomerName(?string $name): string
    {
        $safeName = trim((string) $name);

        return $safeName !== '' ? $safeName : 'بەڕێز / العميل الكريم';
    }

    private function safeDeviceName(?string $deviceName): string
    {
        $safeName = trim((string) $deviceName);

        return $safeName !== '' ? $safeName : 'TV';
    }

    public function sendPromiseReminderMessage(ServiceJob $job): bool
    {
        if (! $this->isConfigured()) {
            Log::warning('WhatsApp: Skipping promise reminder - service not configured', [
                'job_code' => $job->job_code,
            ]);

            return false;
        }

        if (! $job->customer_phone) {
            Log::info('WhatsApp: Skipping promise reminder - missing customer phone', [
                'job_code' => $job->job_code,
            ]);

            return false;
        }

        $customerName = $this->safeCustomerName($job->customer_name);
        $deviceName = $this->safeDeviceName($job->tv_model);
        $promiseDate = $job->promised_completion_at
            ? $job->promised_completion_at->format('Y-m-d')
            : 'N/A';

        $message = sprintf(
            "سڵاو %s،\n\nیادکردنەوە: ئامێرەکەتان بۆ چاككراوە سبەینێ (%s) دیاری کراوە.\n\nژمارەی جۆب: %s\nئامێر: %s\n\nژمارەی سەنتەر: %s\n\nمرحبا %s،\n\nتذكير: موعد تسليم جهازكم هو %s.\n\nرقم الطلب: %s\nالجهاز: %s\n\nرقم المركز: %s",
            $customerName,
            $promiseDate,
            (string) $job->job_code,
            $deviceName,
            $this->supportNumber,
            $customerName,
            $promiseDate,
            (string) $job->job_code,
            $deviceName,
            $this->supportNumber,
        );

        return $this->sendMessage($job->customer_phone, $message, 'promise_reminder');
    }

    private function safeCategory(?string $category): string
    {
        $safeCategory = trim((string) $category);

        return $safeCategory !== '' ? $safeCategory : 'OTHER';
    }
}
