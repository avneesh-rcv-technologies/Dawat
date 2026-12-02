<?php

namespace Modules\WebPushNotification\Support;

use Modules\Acl\Notifications\CustomerCreatedNotification;
use Modules\Acl\Notifications\CustomerPasswordResetNotification;
use Modules\Acl\Notifications\CustomerProfileUpdatedNotification;
use Modules\Acl\Notifications\CustomerRegisteredNotification;
use Modules\DietaryManagment\Notifications\DietaryCertificateApprovedNotification;
use Modules\DietaryManagment\Notifications\DietaryCertificateChangesRequestedNotification;
use Modules\DietaryManagment\Notifications\DietaryCertificateRejectedNotification;
use Modules\DietaryManagment\Notifications\DietaryCertificateResubmittedNotification;
use Modules\DietaryManagment\Notifications\DietaryCertificateSubmittedNotification;
use Modules\DietaryManagment\Notifications\DietaryCertificateUnderReviewNotification;
use Modules\KYC\Notifications\KycMessageNotification;
use Modules\KYC\Notifications\KycStatusNotification;
use Modules\Orders\Notifications\OrderCancelledNotification;
use Modules\Orders\Notifications\OrderConfirmedNotification;
use Modules\Orders\Notifications\OrderCreatedNotification;
use Modules\Orders\Notifications\OrderDeliveredNotification;
use Modules\Orders\Notifications\OrderShippedNotification;
use Modules\Orders\Notifications\OrderStatusUpdateNotification;
use Modules\Payments\Notifications\CodPaymentReceivedNotification;
use Modules\Payments\Notifications\PaymentFailedNotification;
use Modules\Payments\Notifications\PaymentInitiatedNotification;
use Modules\Payments\Notifications\PaymentRefundedNotification;
use Modules\Payments\Notifications\PaymentSuccessNotification;
use Modules\Payments\Notifications\RefundStatusUpdateNotification;
use Modules\Restaurant\Notifications\FinalOnboardingApprovedNotification;
use Modules\Restaurant\Notifications\OnboardingRefillRequestedNotification;
use Modules\Restaurant\Notifications\RestaurantApprovedNotification;
use Modules\Restaurant\Notifications\RestaurantBankingApprovedNotification;
use Modules\Restaurant\Notifications\RestaurantBankingRejectedNotification;
use Modules\Restaurant\Notifications\RestaurantBankingResubmittedNotification;
use Modules\Restaurant\Notifications\RestaurantBankingSubmittedNotification;
use Modules\Restaurant\Notifications\RestaurantBankingUpdatedNotification;
use Modules\Restaurant\Notifications\RestaurantCreatedNotification;
use Modules\Restaurant\Notifications\RestaurantOnboardingConfirmationNotification;
use Modules\Restaurant\Notifications\RestaurantOnboardingNotification;
use Modules\Restaurant\Notifications\RestaurantOrderReceivedNotification;
use Modules\Restaurant\Notifications\RestaurantPasswordResetNotification;
use Modules\Restaurant\Notifications\RestaurantRejectedNotification;
use Modules\Restaurant\Notifications\RestaurantStatusChangedNotification;
use Modules\Restaurant\Notifications\RestaurantTaxApprovedNotification;
use Modules\Restaurant\Notifications\RestaurantTaxRejectedNotification;
use Modules\Restaurant\Notifications\RestaurantTaxResubmittedNotification;
use Modules\Restaurant\Notifications\RestaurantTaxSubmittedNotification;
use Modules\WebPushNotification\Models\NotificationTemplate;
use Modules\EmailNotification\Models\NotificationTemplate as EmailTemplate;
use Modules\Notifications\Support\NotificationMessageLayout;

class WebPushTemplateCatalog
{
    /** Use the full seeded template in the inbox, while keeping device pushes short. */
    public static function inboxContent($notification, array $mapping, array $push): string
    {
        if (!empty($mapping['email'])) {
            $email = EmailTemplate::where('id', $mapping['email'])->first();
            if ($email) {
                return $email->compile($notification->getVariables())['content'];
            }
        }

        // Push-only events still use the same branded layout in both inboxes.
        return NotificationMessageLayout::render($push['subject'], $push['content']);
    }

    public static function seed(string $eventOrName): NotificationTemplate
    {
        foreach (self::definitions() as $definition) {
            if ($definition['event'] !== $eventOrName && $definition['name'] !== $eventOrName) {
                continue;
            }
            $template = NotificationTemplate::firstOrNew(['name' => $definition['name']]);
            if (! $template->exists) {
                $template->is_active = true;
            }
            $template->fill(collect($definition)->only(['subject', 'body', 'variables'])->all())->save();

            return $template;
        }

        throw new \InvalidArgumentException('Unknown web-push template: '.$eventOrName);
    }

    /** Stable event/template names retain existing channel mappings. */
    public static function definitions(): array
    {
        $rows = [
            ['order_created', 'order_created', OrderCreatedNotification::class, 'Order received', 'We received your order {{order_number}}. Total: {{order_total}}.', ['notify_admin' => false, 'notify_vendor' => false, 'notify_customer' => true]],
            ['order_status_updated', 'order_status_update', OrderStatusUpdateNotification::class, 'Order status updated', 'Order {{order_number}} is now {{new_status}}.', ['notify_admin' => false, 'notify_vendor' => false, 'notify_customer' => true]],
            ['order_confirmed', 'order_confirmed', OrderConfirmedNotification::class, 'Order accepted', 'The restaurant has accepted your order {{order_number}}.', ['notify_admin' => false, 'notify_vendor' => false, 'notify_customer' => true]],
            ['order_shipped', 'order_shipped', OrderShippedNotification::class, 'Your order is on its way', 'Order {{order_number}} is out for delivery. Estimated arrival: {{estimated_delivery}}.', ['notify_admin' => false, 'notify_vendor' => false, 'notify_customer' => true]],
            ['order_delivered', 'order_delivered', OrderDeliveredNotification::class, 'Order completed', 'Your order {{order_number}} is complete. Thank you for ordering with us.', ['notify_admin' => false, 'notify_vendor' => false, 'notify_customer' => true]],
            ['order_cancelled', 'order_cancelled', OrderCancelledNotification::class, 'Order cancelled', 'Order {{order_number}} was cancelled. Reason: {{cancellation_reason}}.', ['notify_admin' => false, 'notify_vendor' => false, 'notify_customer' => true]],
            ['payment_initiated', 'payment_initiated', PaymentInitiatedNotification::class, 'Payment processing', 'Your payment for order {{order_number}} is being processed. We will notify you when it is confirmed.', ['notify_admin' => false, 'notify_customer' => true]],
            ['payment_success', 'payment_success', PaymentSuccessNotification::class, 'Payment received', 'We received {{payment_amount}} for order {{order_number}}.', ['notify_customer' => true]],
            ['payment_failed', 'payment_failed', PaymentFailedNotification::class, 'Payment unsuccessful', 'Your payment for order {{order_number}} could not be completed. Please try again.', ['notify_admin' => false, 'notify_customer' => true]],
            ['payment_refunded', 'payment_refunded', PaymentRefundedNotification::class, 'Refund processed', 'A refund of {{refund_amount}} has been processed for order {{order_number}}.', ['notify_admin' => false, 'notify_customer' => true]],
            ['cod_payment_received', 'cod_payment_received', CodPaymentReceivedNotification::class, 'Cash payment received', 'Cash payment of {{payment_amount}} was recorded for order {{order_number}}. Your payment status is now paid.', ['notify_admin' => false, 'notify_customer' => true, 'notify_restaurant' => false]],
            ['dietary_certificate_submitted', 'dietary_certificate_submitted', DietaryCertificateSubmittedNotification::class, 'Certificate submitted', '{{certificate_name}} for {{restaurant_name}} was received and is awaiting review.', ['notify_admin' => true, 'notify_restaurant' => true]],
            ['dietary_certificate_resubmitted', 'dietary_certificate_resubmitted', DietaryCertificateResubmittedNotification::class, 'Certificate resubmitted', 'Updated {{certificate_name}} for {{restaurant_name}} was received and is awaiting review.', ['notify_admin' => true, 'notify_restaurant' => true]],
            ['dietary_certificate_under_review', 'dietary_certificate_under_review', DietaryCertificateUnderReviewNotification::class, 'Certificate under review', 'We are reviewing {{certificate_name}} for {{restaurant_name}}.', ['notify_admin' => false, 'notify_restaurant' => true]],
            ['dietary_certificate_approved', 'dietary_certificate_approved', DietaryCertificateApprovedNotification::class, 'Certificate approved', '{{certificate_name}} for {{restaurant_name}} has been approved.', ['notify_admin' => false, 'notify_restaurant' => true]],
            ['dietary_certificate_rejected', 'dietary_certificate_rejected', DietaryCertificateRejectedNotification::class, 'Certificate not approved', '{{certificate_name}} for {{restaurant_name}} was not approved. Feedback: {{admin_notes}}.', ['notify_admin' => false, 'notify_restaurant' => true]],
            ['dietary_certificate_changes_requested', 'dietary_certificate_changes_requested', DietaryCertificateChangesRequestedNotification::class, 'Certificate changes requested', 'Please update {{certificate_name}} for {{restaurant_name}}. Feedback: {{admin_notes}}.', ['notify_admin' => false, 'notify_restaurant' => true]],
            ['customer_password_reset', 'customer_password_reset', CustomerPasswordResetNotification::class, 'Password updated', 'Your account password was updated on {{reset_time}}. If you did not make this change, contact support.', ['notify_customer' => true]],
            ['restaurant_onboarding', 'restaurant_onboarding', RestaurantOnboardingNotification::class, 'New restaurant application', '{{restaurant_name}} in {{restaurant_city}} submitted an application. Open onboarding to review it.', ['notify_admin' => true]],
            ['restaurant_onboarding_confirmation', 'restaurant_onboarding_confirmation', RestaurantOnboardingConfirmationNotification::class, 'Application received', 'We received the application for {{restaurant_name}}. We will notify you when the review is complete.', ['notify_restaurant' => true]],
            ['restaurant_created', 'restaurant_created', RestaurantCreatedNotification::class, 'Restaurant profile created', 'The profile for {{restaurant_name}} is ready. Sign in to continue setting up your restaurant.', ['notify_restaurant' => true]],
            ['restaurant_approved', 'restaurant_approved', RestaurantApprovedNotification::class, 'Restaurant application approved', 'The application for {{restaurant_name}} has been approved. Sign in to view the next steps.', ['notify_restaurant' => true]],
            ['restaurant_rejected', 'restaurant_rejected', RestaurantRejectedNotification::class, 'Application review update', 'The application for {{restaurant_name}} was not approved. Reason: {{rejection_reason}}.', ['notify_restaurant' => true]],
            ['restaurant_status_changed', 'restaurant_status_changed', RestaurantStatusChangedNotification::class, 'Restaurant status updated', 'The status of {{restaurant_name}} is now {{restaurant_status}}.', ['notify_restaurant' => true]],
            ['restaurant_order_received', 'restaurant_order_received', RestaurantOrderReceivedNotification::class, 'New order received', 'Order {{order_number}} from {{customer_name}} is ready to review. Total: {{order_total}}.', ['notify_restaurant' => true]],
            ['restaurant_password_reset', 'restaurant_password_reset', RestaurantPasswordResetNotification::class, 'Password updated', 'Your restaurant account password was updated on {{reset_time}}. If you did not make this change, contact support.', ['notify_restaurant' => true]],
            ['restaurant_banking_submitted', 'restaurant_banking_submitted', RestaurantBankingSubmittedNotification::class, 'Banking details received', 'Banking details for {{restaurant_name}} were received on {{updated_at}} and are awaiting review.', ['notify_admin' => true, 'notify_restaurant' => true]],
            ['restaurant_banking_updated', 'restaurant_banking_updated', RestaurantBankingUpdatedNotification::class, 'Banking details updated', 'Updated banking details for {{restaurant_name}} were received on {{updated_at}} and are awaiting review.', ['notify_admin' => true, 'notify_restaurant' => true]],
            ['restaurant_banking_approved', 'restaurant_banking_approved', RestaurantBankingApprovedNotification::class, 'Banking details approved', 'Banking details for {{restaurant_name}} were approved on {{reviewed_at}}.', ['notify_admin' => false, 'notify_restaurant' => true]],
            ['restaurant_banking_rejected', 'restaurant_banking_rejected', RestaurantBankingRejectedNotification::class, 'Banking details need attention', 'Banking details for {{restaurant_name}} were not approved. Reason: {{rejection_reason}}. Please update and resubmit.', ['notify_admin' => false, 'notify_restaurant' => true]],
            ['restaurant_tax_submitted', 'restaurant_tax_submitted', RestaurantTaxSubmittedNotification::class, 'Tax details received', '{{tax_type}} tax details for {{restaurant_name}} were received on {{updated_at}} and are awaiting review.', ['notify_admin' => true, 'notify_restaurant' => true]],
            ['restaurant_tax_approved', 'restaurant_tax_approved', RestaurantTaxApprovedNotification::class, 'Tax details approved', '{{tax_type}} tax details for {{restaurant_name}} were approved on {{reviewed_at}}.', ['notify_admin' => false, 'notify_restaurant' => true]],
            ['restaurant_tax_rejected', 'restaurant_tax_rejected', RestaurantTaxRejectedNotification::class, 'Tax details need attention', '{{tax_type}} tax details for {{restaurant_name}} were not approved. Reason: {{rejection_reason}}. Please update and resubmit.', ['notify_admin' => false, 'notify_restaurant' => true]],
            ['final_onboarding_approved', 'final_onboarding_approved', FinalOnboardingApprovedNotification::class, 'Your restaurant is ready', 'All required onboarding steps for {{restaurant_name}} are approved. Your restaurant is now active.', ['notify_admin' => false, 'notify_restaurant' => true]],
            ['restaurant_banking_resubmitted', 'restaurant_banking_resubmitted', RestaurantBankingResubmittedNotification::class, 'Banking details resubmitted', 'Banking details for {{restaurant_name}} were resubmitted on {{updated_at}} and are awaiting a new review.', ['notify_admin' => true, 'notify_restaurant' => true]],
            ['restaurant_tax_resubmitted', 'restaurant_tax_resubmitted', RestaurantTaxResubmittedNotification::class, 'Tax details resubmitted', 'Tax details for {{restaurant_name}} were resubmitted on {{updated_at}} and are awaiting a new review.', ['notify_admin' => true, 'notify_restaurant' => true]],
            ['onboarding_refill_requested', 'onboarding_refill_requested', OnboardingRefillRequestedNotification::class, 'Onboarding changes requested', 'Please update {{document_name}} in {{step_name}}. Reason: {{reason}}. Resubmit the details when ready.', ['notify_admin' => false, 'notify_restaurant' => true]],
            ['kyc_status', 'KYC Status Update', KycStatusNotification::class, 'Identity verification update', '{{status_message}}', ['notify_admin' => false, 'notify_owner' => true]],
            ['kyc_message', 'KYC Message Notification', KycMessageNotification::class, 'New verification message', 'You have a new message about {{kyc_type_name}}. Open your verification details to view it.', ['notify_owner' => true]],
            ['customer_created', 'customer_created', CustomerCreatedNotification::class, 'Welcome to {{app_name}}', 'Hello {{customer_name}}, your account is ready. Explore restaurants and discover your next meal.', ['notify_admin' => false, 'notify_customer' => true]],
            ['customer_registered', 'customer_registered', CustomerRegisteredNotification::class, 'Registration complete', 'Your account has been created. You can now explore restaurants and place an order.', ['notify_customer' => true]],
            ['customer_profile_updated', 'customer_profile_updated', CustomerProfileUpdatedNotification::class, 'Profile updated', 'Your profile changes have been saved.', ['notify_customer' => true]],
            ['refund_status_updated', 'refund_status_updated', RefundStatusUpdateNotification::class, 'Refund update: {{refund_status}}', 'Refund of {{refund_amount}} for order {{order_number}}: {{status_message}}', ['notify_admin' => false, 'notify_customer' => true]],
        ];

        return array_map(function ($row) {
            [$event, $name, $class, $subject, $body, $recipients] = $row;
            // Metadata does not require an order/customer or constructor side effects.
            $notification = (new \ReflectionClass($class))->newInstanceWithoutConstructor();

            return ['event' => $event, 'name' => $name, 'notification_class' => $class,
                'subject' => $subject, 'body' => $body, 'recipients' => $recipients,
                'variables' => $notification->getAvailableVariables()];
        }, $rows);
    }
}
