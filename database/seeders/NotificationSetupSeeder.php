<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Acl\Database\Seeders\AdminEmailVerificationSeeder;
use Modules\Acl\Database\Seeders\AdminPasswordResetNotificationSeeder;
use Modules\Acl\Database\Seeders\CustomerNotificationSeeder;
use Modules\Acl\Database\Seeders\CustomerPasswordResetNotificationSeeder;
use Modules\Activitylog\Database\Seeders\OtpAccessRequestSeeder;
use Modules\DietaryManagment\Database\Seeders\DietaryNotificationSeeder;
use Modules\EmailNotification\Database\Seeders\EmailNotificationDatabaseSeeder;
use Modules\KYC\Database\Seeders\KycDocumentReSubmissionNotificationSeeder;
use Modules\KYC\Database\Seeders\KycDocumentSubmissionNotificationSeeder;
use Modules\KYC\Database\Seeders\KycMessageNotificationSeeder;
use Modules\KYC\Database\Seeders\KycNotificationSeeder;
use Modules\KYC\Database\Seeders\KycStatusNotificationSeeder;
use Modules\Orders\Database\Seeders\OrderCommissionNotificationSeeder;
use Modules\Orders\Database\Seeders\OrderNotificationSeeder;
use Modules\Payments\Database\Seeders\CashPaymentNotificationSeeder;
use Modules\Payments\Database\Seeders\PaymentNotificationSeeder;
use Modules\Payments\Database\Seeders\RefundNotificationSeeder;
use Modules\Restaurant\Database\Seeders\FinalOnboardingApprovedNotificationSeeder;
use Modules\Restaurant\Database\Seeders\OnboardingRefillRequestedNotificationSeeder;
use Modules\Restaurant\Database\Seeders\RestaurantBankingNotificationSeeder;
use Modules\Restaurant\Database\Seeders\RestaurantCommissionAcceptedNotificationSeeder;
use Modules\Restaurant\Database\Seeders\RestaurantNotificationSeeder;
use Modules\Restaurant\Database\Seeders\RestaurantOnboardingEmailVerificationSeeder;
use Modules\Restaurant\Database\Seeders\RestaurantPasswordResetNotificationSeeder;
use Modules\Restaurant\Database\Seeders\RestaurantResubmittedDetailsNotificationSeeder;
use Modules\Restaurant\Database\Seeders\RestaurantTaxNotificationSeeder;
use Modules\Twilio\Database\Seeders\OtpNotificationSeeder;
use Modules\WebPushNotification\Database\Seeders\WebPushNotificationDatabaseSeeder;

class NotificationSetupSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // Older module seeders set default recipients and enabled flags on every run.
            // Refresh their content while retaining the administrator's delivery settings.
            $channels = DB::table('notification_channels')->get();
            $mappings = DB::table('notification_mappings')->get();
            $enabledStates = [];
            foreach (['email_templates' => 'status', 'webpush_notification_templates' => 'is_active', 'sms_templates' => 'is_active'] as $table => $column) {
                if (Schema::hasTable($table)) {
                    $enabledStates[$table] = ['column' => $column, 'values' => DB::table($table)->pluck($column, 'id')];
                }
            }
            $this->call([
                NotificationChannelsSeeder::class,
                EmailNotificationDatabaseSeeder::class,
                CustomerNotificationSeeder::class,
                KycNotificationSeeder::class,
                OrderNotificationSeeder::class,
                OrderCommissionNotificationSeeder::class,
                PaymentNotificationSeeder::class,
                CashPaymentNotificationSeeder::class,
                RefundNotificationSeeder::class,
                OtpNotificationSeeder::class,
                DietaryNotificationSeeder::class,
                AdminEmailVerificationSeeder::class,
                AdminPasswordResetNotificationSeeder::class,
                CustomerPasswordResetNotificationSeeder::class,
                RestaurantNotificationSeeder::class,
                RestaurantOnboardingEmailVerificationSeeder::class,
                RestaurantPasswordResetNotificationSeeder::class,
                RestaurantBankingNotificationSeeder::class,
                RestaurantCommissionAcceptedNotificationSeeder::class,
                RestaurantTaxNotificationSeeder::class,
                FinalOnboardingApprovedNotificationSeeder::class,
                RestaurantResubmittedDetailsNotificationSeeder::class,
                OnboardingRefillRequestedNotificationSeeder::class,
                KycStatusNotificationSeeder::class,
                KycMessageNotificationSeeder::class,
                KycDocumentSubmissionNotificationSeeder::class,
                KycDocumentReSubmissionNotificationSeeder::class,
                OtpAccessRequestSeeder::class,
                WebPushNotificationDatabaseSeeder::class,
            ]);

            foreach ($channels as $channel) {
                DB::table('notification_channels')->where('id', $channel->id)->update(
                    collect((array) $channel)->except(['id', 'created_at', 'updated_at'])->all()
                );
            }
            foreach ($mappings as $mapping) {
                DB::table('notification_mappings')->where('id', $mapping->id)->update(
                    collect((array) $mapping)->except(['id', 'event_id', 'channel_id', 'created_at', 'updated_at'])->all()
                );
            }
            foreach ($enabledStates as $table => $state) {
                foreach ($state['values'] as $id => $value) {
                    DB::table($table)->where('id', $id)->update([$state['column'] => $value]);
                }
            }
            // Resolve missing/invalid links only after restoring existing delivery choices.
            $this->call(NotificationTemplateMappingSeeder::class);
        });
    }
}
