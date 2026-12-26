<?php

declare(strict_types=1);

namespace Enlivy\Enums\Organization;

use Enlivy\Enums\Concern\EnumValues;

enum EntityManifest: string
{
    use EnumValues;

    case USER = 'user';
    case USER_ADDRESS = 'user_address';
    case USER_ROLE = 'user_role';
    case TAG = 'tag';
    case INVOICE = 'invoice';
    case INVOICE_PREFIX = 'invoice_prefix';
    case RECEIPT = 'receipt';
    case RECEIPT_PREFIX = 'receipt_prefix';
    case PRODUCT = 'product';
    case TAX_RATE = 'tax_rate';
    case TAX_CLASS = 'tax_class';
    case BILLING_SCHEDULE = 'billing_schedule';
    case BILLING_SCHEDULED_PAYMENT = 'billing_scheduled_payment';
    case BANK_ACCOUNT = 'bank_account';
    case BANK_ACCOUNT_STATEMENT = 'bank_account_statement';
    case BANK_TRANSACTION = 'bank_transaction';
    case BANK_TRANSACTION_CONNECTION = 'bank_transaction_connection';
    case BANK_TRANSACTION_COST_TYPE = 'bank_transaction_cost_type';
    case CONTRACT = 'contract';
    case CONTRACT_PREFIX = 'contract_prefix';
    case CONTRACT_STATUS = 'contract_status';
    case CONTRACT_SIGNATURE = 'contract_signature';
    case PAYSLIP = 'payslip';
    case PROJECT = 'project';
    case TASK = 'task';
    case TASK_STAGE = 'task_stage';
    case PROSPECT = 'prospect';
    case PROSPECT_STAGE = 'prospect_stage';
    case PROSPECT_PIPELINE = 'prospect_pipeline';
    case PROSPECT_ACTIVITY = 'prospect_activity';
    case GUIDELINE = 'guideline';
    case PLAYBOOK = 'playbook';
    case REPORT = 'report';
    case REPORT_SCHEMA = 'report_schema';
    case BILLING_PACKAGE = 'billing_package';
    case PROPOSAL = 'proposal';
    case FILE = 'file';
    case EMPLOYMENT = 'employment';
    case WORKING_TIME_TERM = 'working_time_term';
    case WORKING_TIME_DAY = 'working_time_day';
    case HELPDESK_CONVERSATION = 'helpdesk_conversation';
    case HELPDESK_INBOX = 'helpdesk_inbox';
    case HELPDESK_TEAMMATE = 'helpdesk_teammate';
    case HELPDESK_VISITOR = 'helpdesk_visitor';
    case HELPDESK_PROACTIVE_MESSAGE = 'helpdesk_proactive_message';
    case HELPDESK_INBOUND_EMAIL_RULE = 'helpdesk_inbound_email_rule';
    case HELPDESK_TEAM = 'helpdesk_team';
    case ENGAGEMENT_EMAIL = 'engagement_email';
    case ENGAGEMENT_LIST = 'engagement_list';
    case ENGAGEMENT_SEQUENCE = 'engagement_sequence';
    case ACCOUNTING_BOOK_FILE = 'accounting_book_file';
    case ACCOUNTING_OPENING_IMPORT = 'accounting_opening_import';
    case ASSET_PLACE = 'asset_place';
    case ASSET_TYPE = 'asset_type';
    case ASSET = 'asset';
    case ASSET_MOVEMENT = 'asset_movement';
    case ASSET_COUNT = 'asset_count';
    case CASH_REGISTER = 'cash_register';
    case CASH_REGISTER_Z_REPORT = 'cash_register_z_report';
}
