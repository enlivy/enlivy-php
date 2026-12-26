<?php

declare(strict_types=1);

namespace Enlivy\Enums\Organization;

use Enlivy\Enums\Concern\EnumValues;

enum NotificationEventTypes: string
{
    use EnumValues;

    case WEEKLY_RECAP = 'weekly_recap';
    case NETWORK_EXCHANGE_SYNC = 'network_exchange_sync';
    case PEPPOL_INSTITUTION_ACCESS_BLOCKED = 'peppol_institution_access_blocked';
    case NETWORK_EXCHANGE_OBJECTED = 'network_exchange_objected';
    case CUSTOM_PORTAL_AUTHENTICATION = 'custom_portal_authentication';
    case CLIENT_PORTAL_SIGN_IN = 'client_portal_sign_in';
    case TEST = 'test';
    case INVOICE = 'invoice';
    case INVOICE_PAYMENT_REMINDER = 'invoice_payment_reminder';
    case INVOICE_PAYMENT_RECEIVED = 'invoice_payment_received';
    case INVOICE_PAYMENT_FAILED = 'invoice_payment_failed';
    case INVOICE_PAYMENT_ACTION_REQUIRED = 'invoice_payment_action_required';
    case INVOICE_PROFORMA_LAPSED = 'invoice_proforma_lapsed';
    case PROPOSAL = 'proposal';
    case PROPOSAL_VIEWED = 'proposal_viewed';
    case PROPOSAL_ACCEPTED = 'proposal_accepted';
    case PROPOSAL_REJECTED = 'proposal_rejected';
    case PROPOSAL_EXPIRED = 'proposal_expired';
    case PROPOSAL_CONTRACT_GENERATED = 'proposal_contract_generated';
    case REPORT = 'report';
    case CUSTOMER_RECAP = 'customer_recap';
    case PROSPECT_STAGE = 'prospect_stage';
    case ENGAGEMENT_EMAIL = 'engagement_email';
    case CONTRACT_SIGNING_INVITATION = 'contract_signing_invitation';
    case CONTRACT_SIGNING_CODE = 'contract_signing_code';
    case CONTRACT_PARTY_SIGNED_SUCCESS = 'contract_party_signed_success';
    case CONTRACT_PARTY_SIGNED_NOTIFICATION = 'contract_party_signed_notification';
    case CONTRACT_ALL_PARTIES_SIGNED = 'contract_all_parties_signed';
    case TENANT_BILLING_TRIAL_REMINDER = 'tenant_billing_trial_reminder';
    case TENANT_BILLING_TERMS_CHANGED = 'tenant_billing_terms_changed';
    case TENANT_BILLING_UPCOMING_CHARGE = 'tenant_billing_upcoming_charge';
    case TENANT_BILLING_PAYMENT_SUCCEEDED = 'tenant_billing_payment_succeeded';
    case TENANT_BILLING_PAYMENT_FAILED = 'tenant_billing_payment_failed';
    case TENANT_BILLING_PAYMENT_METHOD_REQUIRED = 'tenant_billing_payment_method_required';
    case TENANT_BILLING_BILLING_RESUMED = 'tenant_billing_billing_resumed';
    case TENANT_BILLING_BILLING_POSTPONED = 'tenant_billing_billing_postponed';
    case PAYMENT_UPCOMING = 'payment_upcoming';
    case PAYMENT_NEEDS_ATTENTION = 'payment_needs_attention';
    case BILLING_SCHEDULE_STARTED = 'billing_schedule_started';
    case BILLING_SCHEDULE_PAYMENT_FAILED = 'billing_schedule_payment_failed';
    case BILLING_SCHEDULE_CANCELLED = 'billing_schedule_cancelled';
    case HELPDESK_CONVERSATION_ASSIGNED = 'helpdesk_conversation_assigned';
    case HELPDESK_CONVERSATION_UNANSWERED = 'helpdesk_conversation_unanswered';
    case HELPDESK_CONVERSATION_OVERDUE = 'helpdesk_conversation_overdue';
    case HELPDESK_INBOUND_EMAIL_HELD = 'helpdesk_inbound_email_held';
    case TASK_ASSIGNED = 'task_assigned';
    case TASK_COMPLETED = 'task_completed';
    case TASKS_DUE_DIGEST = 'tasks_due_digest';
}
