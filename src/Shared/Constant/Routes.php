<?php

namespace App\Shared\Constant;

/**
 * Route names. Controllers declare their routes with these constants so a route can be renamed in one place.
 * (Twig templates still use the literal names with path().)
 */
final class Routes
{
    public const ADMIN_BUDGET = 'admin_budget';
    public const ADMIN_COMPANY_BOOKINGS = 'admin_company_bookings';
    public const ADMIN_DASHBOARD = 'admin_dashboard';
    public const ADMIN_PENDING_BOOKINGS = 'admin_pending_bookings';
    public const ADMIN_USER_DELETE = 'admin_user_delete';
    public const ADMIN_USER_DELETE_FORM = 'admin_user_delete_form';
    public const ADMIN_USER_EDIT = 'admin_user_edit';
    public const ADMIN_USER_EMAIL_EXISTS = 'admin_user_email_exists';
    public const ADMIN_USER_INDEX = 'admin_user_index';
    public const ADMIN_USER_LIST = 'admin_user_list';
    public const ADMIN_USER_NEW = 'admin_user_new';
    public const ADMIN_USER_SHOW = 'admin_user_show';
    public const APP_CONTACT = 'app_contact';
    public const APP_FORGOT_PASSWORD = 'app_forgot_password';
    public const APP_HOME = 'app_home';
    public const APP_HOME_LEGACY = 'app_home_legacy';
    public const APP_LOGIN = 'app_login';
    public const APP_LOGOUT = 'app_logout';
    public const APP_REGISTER = 'app_register';
    public const APP_RESET_PASSWORD = 'app_reset_password';
    public const BOOKING_APPROVE = 'booking_approve';
    public const BOOKING_CONFIRMATION = 'booking_confirmation';
    public const BOOKING_DELETE = 'booking_delete';
    public const BOOKING_DELETE_FORM = 'booking_delete_form';
    public const BOOKING_INDEX = 'booking_index';
    public const BOOKING_LIST = 'booking_list';
    public const BOOKING_PAYMENT = 'booking_payment';
    public const BOOKING_PAYMENT_DEMO = 'booking_payment_demo';
    public const BOOKING_PAYMENT_RETURN = 'booking_payment_return';
    public const BOOKING_REJECT = 'booking_reject';
    public const BOOKING_RESULTS = 'booking_results';
    public const BOOKING_SELECTION = 'booking_selection';
    public const BOOKING_SEND_EMAILS = 'booking_send_emails';
    public const CONSULTANT_DASHBOARD = 'consultant_dashboard';
    public const NEW_BOOKING_REQUEST = 'new_booking_request';
    public const PROFILE = 'profile';
    public const PROFILE_DELETE = 'profile_delete';
    public const PROFILE_EDIT = 'profile_edit';

    private function __construct()
    {
    }
}
