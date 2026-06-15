<?php

namespace App\Services;

class EmailTemplateService
{
    public const TYPES = [
        'job_application' => 'Job Application',
        'sales' => 'Sales',
        'follow_up' => 'Follow Up',
        'partnership' => 'Partnership',
        'custom' => 'Custom',
        'restaurant_offer' => 'Restaurant Offer',
        'whatsapp_outreach' => 'WhatsApp Outreach',
        'service_pitch' => 'Service Pitch',
        'cold_email' => 'Cold Email',
        'client_reactivation' => 'Client Reactivation',
        'festival_offer' => 'Festival Offer',
        'discount_offer' => 'Discount Offer',
        'appointment_reminder' => 'Appointment Reminder',
        'event_invitation' => 'Event Invitation',
        'product_launch' => 'Product Launch',
        'real_estate_lead' => 'Real Estate Lead',
        'clinic_follow_up' => 'Clinic Follow Up',
    ];

    public const TONES = ['professional', 'friendly', 'short', 'premium', 'direct', 'human', 'luxury', 'urgent_but_polite'];

    public const LANGUAGES = ['English', 'Hindi', 'Hinglish'];

    public function generate(array $data): array
    {
        return $this->generateFree($data);
    }

    public function generateFree(array $data): array
    {
        $type = $data['type'] ?? 'custom';
        $senderName = $data['senderName'] ?? 'Your Name';
        $senderCompany = $data['senderCompany'] ?? null;
        $company = $data['company'] ?? 'your company';
        $leadTitle = $data['leadTitle'] ?? null;
        $role = $data['role'] ?? 'the role';
        $skills = $data['skills'] ?? 'relevant experience';
        $service = $data['service'] ?? 'my services';
        $offer = $data['offer'] ?? 'a practical idea';
        $businessType = $data['businessType'] ?? 'business';
        $tone = $data['tone'] ?? 'professional';
        $language = $data['language'] ?? 'English';
        $leadName = $data['leadName'] ?? 'there';
        $signature = $senderCompany ? "{$senderName}\n{$senderCompany}" : $senderName;
        $contextLine = $leadTitle ? " I noticed your role as {$leadTitle}." : '';
        $styleLine = $this->styleLine($tone, $language);

        $template = match ($type) {
            'job_application' => [
                'subject' => "Application for {$role}",
                'body' => "Hi {$leadName},\n\nI hope you are doing well. I am {$senderName}, and I am interested in the {$role} opportunity at {$company}. My background includes {$skills}, and I would be grateful if you could point me to the right application process or hiring contact.\n\nThank you for your time.\n\nBest regards,\n{$signature}",
            ],
            'sales' => [
                'subject' => "Helping {$company} with {$service}",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I help teams with {$service}, especially where {$skills} can create practical business value.{$contextLine} If this is relevant for {$company}, I would be happy to share a concise idea or sample plan.\n\nBest regards,\n{$signature}",
            ],
            'follow_up' => [
                'subject' => "Following up",
                'body' => "Hi {$leadName},\n\nI wanted to follow up on my previous message. If {$service} is relevant for {$company}, I would be glad to connect briefly. If not, no worries at all.\n\nBest regards,\n{$signature}",
            ],
            'partnership' => [
                'subject' => "Partnership idea for {$company}",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I noticed a possible partnership fit around {$service}. With experience in {$skills}, I believe there may be a useful way to collaborate with {$company}.\n\nBest regards,\n{$signature}",
            ],
            'restaurant_offer' => [
                'subject' => "Offer idea for {$company}",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I wanted to share a simple offer idea for {$company}: {$offer}. If this fits your current priorities, I can send a short plan for how it could be positioned clearly to customers.\n\nBest regards,\n{$signature}",
            ],
            'whatsapp_outreach' => [
                'subject' => "Quick WhatsApp outreach note",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I wanted to check whether {$service} would be useful for {$company}. If yes, I can share a short overview here. If not relevant, please let me know and I will not follow up.\n\nBest regards,\n{$signature}",
            ],
            'service_pitch' => [
                'subject' => "{$service} for {$company}",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I help businesses with {$service}, with a focus on {$skills}. I thought this may be useful for {$company}, especially if you are looking for practical improvements without adding complexity.\n\nBest regards,\n{$signature}",
            ],
            'cold_email' => [
                'subject' => "Quick idea for {$company}",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I had a quick idea around {$service} that may be useful for {$company}. If this is relevant, I can send a concise outline. If not, no worries.\n\nBest regards,\n{$signature}",
            ],
            'client_reactivation' => [
                'subject' => "Checking in",
                'body' => "Hi {$leadName},\n\nI hope you have been well. I wanted to reconnect and see whether {$service} could be useful again for {$company}. I can also share what has changed recently and where {$offer} may help.\n\nBest regards,\n{$signature}",
            ],
            'festival_offer' => [
                'subject' => "Festival offer for {$company}",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I wanted to share a festival campaign idea for {$company}: {$offer}. It can be positioned clearly and respectfully for your audience without fake urgency.\n\nBest regards,\n{$signature}",
            ],
            'discount_offer' => [
                'subject' => "Offer idea for {$company}",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I thought {$offer} could be a useful discount offer for {$company}. If relevant, I can share a simple rollout plan.\n\nBest regards,\n{$signature}",
            ],
            'appointment_reminder' => [
                'subject' => "Appointment reminder support for {$company}",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I help {$businessType} teams improve appointment reminders through {$service}. If useful, I can share a short example workflow.\n\nBest regards,\n{$signature}",
            ],
            'event_invitation' => [
                'subject' => "Invitation idea for {$company}",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I wanted to share an event invitation idea around {$offer}. It may help {$company} communicate clearly with the right audience.\n\nBest regards,\n{$signature}",
            ],
            'product_launch' => [
                'subject' => "Launch idea for {$company}",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I help with {$service}, and I thought a focused product launch message around {$offer} could be useful for {$company}.\n\nBest regards,\n{$signature}",
            ],
            'real_estate_lead' => [
                'subject' => "Lead follow-up idea for {$company}",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I wanted to share a practical real estate follow-up idea for {$company}, focused on {$service} and clear next steps for interested leads.\n\nBest regards,\n{$signature}",
            ],
            'clinic_follow_up' => [
                'subject' => "Follow-up idea for {$company}",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I help clinics with {$service}, especially around helpful and respectful patient follow-up. If relevant, I can share a simple workflow.\n\nBest regards,\n{$signature}",
            ],
            default => [
                'subject' => "Quick note from {$senderName}",
                'body' => "Hi {$leadName},\n\nI am {$senderName}. I wanted to reach out regarding {$service}. My background includes {$skills}, and I thought this may be relevant for {$company}.\n\nBest regards,\n{$signature}",
            ],
        };

        if ($styleLine) {
            $template['body'] .= "\n\n" . $styleLine;
        }

        return $template;
    }

    public function fallbackResponse(array $data, string $warning = 'AI unavailable, generated using free template.'): array
    {
        return [
            'success' => true,
            'source' => 'free',
            'mode' => 'free',
            'provider' => null,
            ...$this->generateFree($data),
            'warning' => $warning,
        ];
    }

    private function styleLine(string $tone, string $language): ?string
    {
        if ($language === 'Hindi') {
            return 'Note: This static fallback keeps the message simple; you can translate it to formal Hindi before sending.';
        }

        if ($language === 'Hinglish') {
            return 'Note: This static fallback uses simple English; AI mode can produce professional Hinglish when configured.';
        }

        return $tone === 'short' ? 'If this is not relevant, please reply with Unsubscribe and I will not contact you again.' : null;
    }
}
