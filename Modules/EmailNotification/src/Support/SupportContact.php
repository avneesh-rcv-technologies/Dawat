<?php

namespace Modules\EmailNotification\Support;

class SupportContact
{
    public static function email(): string
    {
        $value = fn_get_setting('general.company.support_email');
        $email = is_string($value) ? trim($value) : '';

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }

    public static function footer(): string
    {
        $email = self::email();
        if ($email === '') {
            return '';
        }

        return 'Need help? Email <a href="mailto:'.e($email).'" style="color:#ff9a66;text-decoration:underline;overflow-wrap:anywhere;">'.e($email).'</a>.';
    }
}
