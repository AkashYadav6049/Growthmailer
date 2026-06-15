<?php

namespace App\Services;

use App\Models\SmtpSetting;
use Illuminate\Support\Facades\Crypt;

class DynamicMailConfigService
{
    public function apply(SmtpSetting $setting): void
    {
        config([
            'mail.default' => $setting->mailer,
            "mail.mailers.{$setting->mailer}.transport" => $setting->mailer,
            "mail.mailers.{$setting->mailer}.host" => $setting->host,
            "mail.mailers.{$setting->mailer}.port" => $setting->port,
            "mail.mailers.{$setting->mailer}.username" => $setting->username,
            "mail.mailers.{$setting->mailer}.password" => Crypt::decryptString($setting->password),
            "mail.mailers.{$setting->mailer}.encryption" => $setting->encryption,
            'mail.from.address' => $setting->from_address,
            'mail.from.name' => $setting->from_name,
        ]);

        app('mail.manager')->purge($setting->mailer);
    }
}
