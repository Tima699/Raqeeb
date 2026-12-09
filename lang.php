<?php
// ===== نظام اللغات لموقع رقيب =====

// تشغيل الجلسة لو ما كانت شغالة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// لو المستخدم ضغط زر تغيير اللغة
if (isset($_GET['lang']) && in_array($_GET['lang'], ['ar', 'en'])) {
    $_SESSION['lang'] = $_GET['lang'];
}

// اللغة الحالية (الافتراضي عربي)
$lang = $_SESSION['lang'] ?? 'ar';
$dir  = ($lang === 'ar') ? 'rtl' : 'ltr';
$other_lang = ($lang === 'ar') ? 'en' : 'ar';

// كل النصوص
$texts = [
    'ar' => [
        // عام
        'brand'          => 'رقيب',
        'switch_lang'    => 'English',
        'tagline'        => 'حارس السيارة الذكية',
        'email'          => 'البريد الإلكتروني',
        'password'       => 'كلمة المرور',
        'username'       => 'اسم المستخدم',
        'login'          => 'تسجيل الدخول',
        'signup'         => 'إنشاء حساب',
        'logout'         => 'تسجيل الخروج',
        'back_home'      => '← العودة للرئيسية',

        // الرئيسية
        'home_title'     => 'رقيب | حارس السيارة الذكية',
        'hero_text'      => 'نظام متطور يعتمد على تقنيات الرؤية الحاسوبية والذكاء الاصطناعي لمراقبة السائق بذكاء، لضمان أعلى مستويات الأمان على الطريق.',
        'start_now'      => 'ابدأ الآن',

        // تسجيل الدخول
        'login_title'    => 'تسجيل الدخول - رقيب',
        'login_sub'      => 'سجل دخولك للوصول إلى النظام',
        'login_btn'      => 'دخول النظام',
        'no_account'     => 'ليس لديك حساب؟',
        'signup_now'     => 'سجل الآن',
        'welcome_admin'  => 'مرحباً بك أيها المسؤول',
        'login_success'  => 'تم تسجيل الدخول بنجاح',
        'login_error'    => 'خطأ: البريد الإلكتروني أو كلمة المرور غير صحيحة',

        // إنشاء حساب
        'signup_title'   => 'إنشاء حساب | رقيب',
        'signup_sub'     => 'إنشاء حساب جديد للمنظومة',
        'signup_btn'     => 'إنشاء الحساب',
        'have_account'   => 'لديك حساب بالفعل؟',
        'login_now'      => 'سجل دخولك',
        'signup_success' => 'تم التسجيل بنجاح!',
        'error'          => 'خطأ',

        // لوحة المستخدم - القائمة
        'user_title'     => 'رقيب | لوحة التحكم',
        'nav_dashboard'  => 'لوحة التحكم',
        'nav_vehicles'   => 'المركبات',
        'nav_alerts'     => 'التنبيهات',
        'nav_settings'   => 'الإعدادات',
        'nav_help'       => 'المساعدة',

        // لوحة التحكم
        'driver_status'  => 'حالة السائق',
        'normal'         => 'طبيعي',
        'camera'         => 'الكاميرا',
        'connected'      => 'متصل',
        'system_status'  => 'حالة النظام',
        'active'         => 'نشط',
        'vehicle_location' => 'موقع المركبة الحالي',
        'all'            => 'الكل',
        'no_alerts'      => 'لا توجد تنبيهات',

        // المركبات
        'register_vehicle'   => '+ تسجيل مركبة',
        'vehicle_success'    => 'تم تسجيل المركبة بنجاح!',
        'no_vehicles'        => 'لا توجد مركبات مسجلة بعد',
        'register_now'       => 'سجّل مركبتك الآن',
        'confirm_delete_vehicle' => 'حذف هذه المركبة؟',
        'new_vehicle'        => 'تسجيل مركبة جديدة',
        'plate'              => 'رقم اللوحة',
        'plate_ph'           => 'مثال: أ ب ج 1234',
        'car_type'           => 'نوع السيارة',
        'other'              => 'أخرى',
        'other_ph'           => 'اكتب نوع السيارة',
        'model'              => 'الموديل',
        'model_ph'           => 'مثال: كامري 2023',
        'car_size'           => 'حجم السيارة',
        'small'              => 'صغيرة',
        'medium'             => 'متوسطة',
        'large'              => 'كبيرة',
        'year'               => 'سنة الصنع',
        'car_color'          => 'لون السيارة',
        'black'              => 'أسود',
        'white'              => 'أبيض',
        'silver'             => 'فضي',
        'dark_gray'          => 'رمادي غامق',
        'red'                => 'أحمر',
        'custom_color'       => 'لون مخصص',
        'submit_vehicle'     => 'تسجيل المركبة',
        'cancel'             => 'إلغاء',

        // الإعدادات
        'settings_success'   => 'تم حفظ التغييرات بنجاح!',
        'account_info'       => 'معلومات الحساب',
        'new_password'       => 'كلمة المرور الجديدة',
        'new_password_ph'    => 'اتركها فارغة إن لم ترد التغيير',
        'save_changes'       => 'حفظ التغييرات',
        'alert_settings'     => 'إعدادات التنبيهات',
        'drowsy_alerts'      => 'تنبيهات النعاس',
        'drowsy_alerts_sub'  => 'إشعار عند اكتشاف نعاس السائق',
        'danger_alerts'      => 'تنبيهات الخطر',
        'danger_alerts_sub'  => 'إشعار فوري عند اكتشاف خطر',
        'location_updates'   => 'تحديثات الموقع',
        'location_updates_sub' => 'إشعار عند تحديث موقع المركبة',
        'silent_mode'        => 'الوضع الصامت',
        'silent_mode_sub'    => 'إيقاف جميع الأصوات',

        // المساعدة
        'help_title'     => 'كيف نقدر نساعدك؟',
        'help_sub'       => 'ابحث عن إجابة لسؤالك أو تواصل معنا مباشرة',
        'faq1_q'         => 'كيف يعمل نظام رقيب؟',
        'faq1_a'         => 'نظام رقيب يستخدم كاميرا متصلة بالسيارة لمراقبة السائق بالوقت الفعلي باستخدام تقنيات الذكاء الاصطناعي والرؤية الحاسوبية لكشف النعاس والتشتت.',
        'faq2_q'         => 'كيف أسجّل مركبتي؟',
        'faq2_a'         => 'اذهب لقسم المركبات من القائمة الجانبية، ثم اضغط على زر "سجّل مركبتك الآن" وأدخل بيانات السيارة.',
        'faq3_q'         => 'كيف أغير كلمة المرور؟',
        'faq3_a'         => 'اذهب لقسم الإعدادات، في قسم معلومات الحساب ستجد خانة كلمة المرور الجديدة، أدخل الكلمة الجديدة واضغط حفظ.',
        'faq4_q'         => 'ماذا أفعل عند ظهور تنبيه خطر؟',
        'faq4_a'         => 'عند ظهور تنبيه خطر يُنصح بإيقاف السيارة في أقرب مكان آمن وأخذ استراحة.',
        'whatsapp'       => 'واتساب',
        'support_hours'  => 'ساعات الدعم',
        'always_available' => '24/7 متاح دائماً',

        // لوحة الأدمن
        'admin_title'    => 'إدارة رقيب | لوحة التحكم الادمن',
        'admin_panel'    => 'لوحة الإدارة',
        'system_online'  => 'النظام متصل',
        'exit'           => 'خروج',
        'live_tracking'  => 'تتبع المركبات المباشر',
        'manage_users'   => 'إدارة المستخدمين',
        'user'           => 'المستخدم',
        'delete'         => 'حذف',
        'confirm_delete_user' => 'حذف هذا العميل نهائياً؟',
        'add_admin'      => 'إضافة مسؤول',
        'new_admin_ph'   => 'اسم الأدمن الجديد',
        'activate'       => 'تفعيل الحساب',
        'current_admins' => 'المدراء الحاليين:',
        'last_seen'      => 'آخر ظهور: ',

        // أنواع التنبيهات (القيم المحفوظة في القاعدة بالعربي)
        'type_نعاس'      => 'نعاس',
        'type_خطر'       => 'خطر',

        // alert_api
        'alert_saved'    => 'تم حفظ التنبيه',
        'bad_request'    => 'طلب غير صحيح',

        // لوحة الأدمن الجديدة
        'nav_users'      => 'المستخدمين',
        'nav_admins'     => 'المدراء',
        'total_users'    => 'عدد المستخدمين',
        'total_vehicles' => 'عدد المركبات',
        'total_alerts'   => 'إجمالي التنبيهات',
        'alerts_today'   => 'تنبيهات اليوم',
        'latest_alerts'  => 'آخر التنبيهات',
        'view_all'       => 'عرض الكل',
        'search_users'   => 'ابحث بالاسم أو الإيميل...',
        'vehicles_count' => 'المركبات',
        'joined'         => 'تاريخ التسجيل',
        'owner'          => 'المالك',
        'type'           => 'النوع',
        'message'        => 'الرسالة',
        'time'           => 'الوقت',
        'no_users'       => 'لا يوجد مستخدمين',
        'admin_added'    => 'تمت إضافة المسؤول بنجاح!',
        'admin_exists'   => 'هذا الإيميل مستخدم مسبقاً',
        'confirm_delete_admin' => 'حذف هذا المسؤول؟',
        'you'            => 'أنت',
        'no_locations'   => 'لا توجد مواقع مسجلة بعد',
        'all_vehicles'   => 'كل المركبات',
        'all_alerts'     => 'كل التنبيهات',

        // التقييمات والإحصائيات
        'nav_feedback'   => 'التقييم',
        'nav_feedbacks'  => 'التقييمات والاقتراحات',
        'rate_title'     => 'قيّم تجربتك مع رقيب',
        'rate_sub'       => 'رأيك يهمنا ويساعدنا نطوّر النظام',
        'your_rating'    => 'تقييمك',
        'suggestion'     => 'اقتراحك أو ملاحظتك',
        'suggestion_ph'  => 'اكتب أي اقتراح أو ملاحظة تحب توصلها لفريق رقيب...',
        'send'           => 'إرسال',
        'feedback_sent'  => 'شكراً لك! وصل تقييمك لفريق رقيب',
        'choose_rating'  => 'اختر عدد النجوم أولاً',
        'my_feedbacks'   => 'تقييماتك السابقة',
        'no_feedback'    => 'لا توجد تقييمات بعد',
        'avg_rating'     => 'متوسط التقييم',
        'new_this_month' => 'مستخدمين جدد هذا الشهر',
        'active_7days'   => 'نشطين آخر 7 أيام',
        'total_logins'   => 'مرات استخدام التطبيق',
        'signups_chart'  => 'التسجيلات خلال آخر 6 أشهر',
        'ratings_dist'   => 'توزيع التقييمات',
        'alerts_ratio'   => 'أنواع التنبيهات',
        'top_cars'       => 'أكثر السيارات تسجيلاً',
        'privacy_note'   => 'الإحصائيات عامة ولا تعرض بيانات أو مواقع المستخدمين حفاظاً على خصوصيتهم',
        'last_login'     => 'آخر دخول',
        'never'          => 'لم يدخل بعد',
        'reviews'        => 'تقييم',
        'no_data'        => 'لا توجد بيانات بعد',

        // استعادة كلمة المرور
        'forgot_link'    => 'نسيت كلمة المرور؟',
        'forgot_title'   => 'استعادة كلمة المرور | رقيب',
        'forgot_head'    => 'استعادة كلمة المرور',
        'forgot_sub'     => 'اكتب بريدك الإلكتروني وجاوب على سؤال الأمان',
        'next'           => 'التالي',
        'security_q'     => 'سؤال الأمان',
        'security_a'     => 'الجواب',
        'security_a_ph'  => 'اكتب جوابك',
        'choose_q'       => 'اختر سؤال الأمان',
        'security_hint'  => 'يُستخدم لاستعادة كلمة المرور إذا نسيتها',
        'sq1'            => 'ما اسم أول مدرسة درست فيها؟',
        'sq2'            => 'ما اسم مدينتك المفضلة؟',
        'sq3'            => 'ما اسم أعز صديق لك في الطفولة؟',
        'sq4'            => 'ما اسم أول حيوان أليف امتلكته؟',
        'confirm_password' => 'تأكيد كلمة المرور',
        'reset_btn'      => 'تغيير كلمة المرور',
        'email_not_found'=> 'هذا البريد غير مسجل',
        'no_question'    => 'هذا الحساب ليس له سؤال أمان. تواصل مع الدعم: support@raqeeb.sa',
        'wrong_answer'   => 'الجواب غير صحيح',
        'pass_mismatch'  => 'كلمتا المرور غير متطابقتين',
        'pass_short'     => 'كلمة المرور لازم تكون 6 أحرف على الأقل',
        'too_many'       => 'محاولات كثيرة خاطئة، حاول مرة ثانية لاحقاً',
        'reset_success'  => 'تم تغيير كلمة المرور بنجاح! تقدر تسجل دخولك الآن',
        'back_login'     => '← العودة لتسجيل الدخول',
    ],

    'en' => [
        // General
        'brand'          => 'Raqeeb',
        'switch_lang'    => 'العربية',
        'tagline'        => 'Smart Car Guardian',
        'email'          => 'Email',
        'password'       => 'Password',
        'username'       => 'Username',
        'login'          => 'Login',
        'signup'         => 'Sign Up',
        'logout'         => 'Logout',
        'back_home'      => '← Back to Home',

        // Home
        'home_title'     => 'Raqeeb | Smart Car Guardian',
        'hero_text'      => 'An advanced system that uses computer vision and artificial intelligence to monitor the driver intelligently, ensuring the highest level of safety on the road.',
        'start_now'      => 'Get Started',

        // Login
        'login_title'    => 'Login - Raqeeb',
        'login_sub'      => 'Sign in to access the system',
        'login_btn'      => 'Sign In',
        'no_account'     => "Don't have an account?",
        'signup_now'     => 'Sign up',
        'welcome_admin'  => 'Welcome, Admin',
        'login_success'  => 'Logged in successfully',
        'login_error'    => 'Error: Incorrect email or password',

        // Sign up
        'signup_title'   => 'Sign Up | Raqeeb',
        'signup_sub'     => 'Create a new account',
        'signup_btn'     => 'Create Account',
        'have_account'   => 'Already have an account?',
        'login_now'      => 'Sign in',
        'signup_success' => 'Registered successfully!',
        'error'          => 'Error',

        // User dashboard - menu
        'user_title'     => 'Raqeeb | Dashboard',
        'nav_dashboard'  => 'Dashboard',
        'nav_vehicles'   => 'Vehicles',
        'nav_alerts'     => 'Alerts',
        'nav_settings'   => 'Settings',
        'nav_help'       => 'Help',

        // Dashboard
        'driver_status'  => 'Driver Status',
        'normal'         => 'Normal',
        'camera'         => 'Camera',
        'connected'      => 'Connected',
        'system_status'  => 'System Status',
        'active'         => 'Active',
        'vehicle_location' => 'Current Vehicle Location',
        'all'            => 'All',
        'no_alerts'      => 'No alerts',

        // Vehicles
        'register_vehicle'   => '+ Add Vehicle',
        'vehicle_success'    => 'Vehicle registered successfully!',
        'no_vehicles'        => 'No vehicles registered yet',
        'register_now'       => 'Register your vehicle now',
        'confirm_delete_vehicle' => 'Delete this vehicle?',
        'new_vehicle'        => 'Register New Vehicle',
        'plate'              => 'Plate Number',
        'plate_ph'           => 'e.g. ABC 1234',
        'car_type'           => 'Car Make',
        'other'              => 'Other',
        'other_ph'           => 'Type the car make',
        'model'              => 'Model',
        'model_ph'           => 'e.g. Camry 2023',
        'car_size'           => 'Car Size',
        'small'              => 'Small',
        'medium'             => 'Medium',
        'large'              => 'Large',
        'year'               => 'Year',
        'car_color'          => 'Car Color',
        'black'              => 'Black',
        'white'              => 'White',
        'silver'             => 'Silver',
        'dark_gray'          => 'Dark Gray',
        'red'                => 'Red',
        'custom_color'       => 'Custom Color',
        'submit_vehicle'     => 'Register Vehicle',
        'cancel'             => 'Cancel',

        // Settings
        'settings_success'   => 'Changes saved successfully!',
        'account_info'       => 'Account Information',
        'new_password'       => 'New Password',
        'new_password_ph'    => 'Leave empty to keep current password',
        'save_changes'       => 'Save Changes',
        'alert_settings'     => 'Alert Settings',
        'drowsy_alerts'      => 'Drowsiness Alerts',
        'drowsy_alerts_sub'  => 'Notify when driver drowsiness is detected',
        'danger_alerts'      => 'Danger Alerts',
        'danger_alerts_sub'  => 'Instant notification when danger is detected',
        'location_updates'   => 'Location Updates',
        'location_updates_sub' => 'Notify when vehicle location updates',
        'silent_mode'        => 'Silent Mode',
        'silent_mode_sub'    => 'Mute all sounds',

        // Help
        'help_title'     => 'How can we help you?',
        'help_sub'       => 'Find an answer to your question or contact us directly',
        'faq1_q'         => 'How does Raqeeb work?',
        'faq1_a'         => 'Raqeeb uses a camera connected to the car to monitor the driver in real time, using artificial intelligence and computer vision to detect drowsiness and distraction.',
        'faq2_q'         => 'How do I register my vehicle?',
        'faq2_a'         => 'Go to the Vehicles section from the side menu, click "Register your vehicle now" and enter the car details.',
        'faq3_q'         => 'How do I change my password?',
        'faq3_a'         => 'Go to Settings. In the Account Information section you will find the New Password field. Enter the new password and click Save.',
        'faq4_q'         => 'What should I do when a danger alert appears?',
        'faq4_a'         => 'When a danger alert appears, it is recommended to stop the car at the nearest safe place and take a break.',
        'whatsapp'       => 'WhatsApp',
        'support_hours'  => 'Support Hours',
        'always_available' => 'Available 24/7',

        // Admin panel
        'admin_title'    => 'Raqeeb Admin | Control Panel',
        'admin_panel'    => 'Admin Panel',
        'system_online'  => 'System Online',
        'exit'           => 'Logout',
        'live_tracking'  => 'Live Vehicle Tracking',
        'manage_users'   => 'User Management',
        'user'           => 'User',
        'delete'         => 'Delete',
        'confirm_delete_user' => 'Permanently delete this user?',
        'add_admin'      => 'Add Admin',
        'new_admin_ph'   => 'New admin username',
        'activate'       => 'Activate Account',
        'current_admins' => 'Current Admins:',
        'last_seen'      => 'Last seen: ',

        // Alert types (stored in the database in Arabic)
        'type_نعاس'      => 'Drowsiness',
        'type_خطر'       => 'Danger',

        // alert_api
        'alert_saved'    => 'Alert saved',
        'bad_request'    => 'Invalid request',

        // New admin panel
        'nav_users'      => 'Users',
        'nav_admins'     => 'Admins',
        'total_users'    => 'Total Users',
        'total_vehicles' => 'Total Vehicles',
        'total_alerts'   => 'Total Alerts',
        'alerts_today'   => 'Alerts Today',
        'latest_alerts'  => 'Latest Alerts',
        'view_all'       => 'View all',
        'search_users'   => 'Search by name or email...',
        'vehicles_count' => 'Vehicles',
        'joined'         => 'Joined',
        'owner'          => 'Owner',
        'type'           => 'Type',
        'message'        => 'Message',
        'time'           => 'Time',
        'no_users'       => 'No users found',
        'admin_added'    => 'Admin added successfully!',
        'admin_exists'   => 'This email is already in use',
        'confirm_delete_admin' => 'Delete this admin?',
        'you'            => 'You',
        'no_locations'   => 'No locations recorded yet',
        'all_vehicles'   => 'All Vehicles',
        'all_alerts'     => 'All Alerts',

        // Ratings & statistics
        'nav_feedback'   => 'Rate Us',
        'nav_feedbacks'  => 'Ratings & Suggestions',
        'rate_title'     => 'Rate your experience with Raqeeb',
        'rate_sub'       => 'Your opinion matters and helps us improve the system',
        'your_rating'    => 'Your rating',
        'suggestion'     => 'Your suggestion or comment',
        'suggestion_ph'  => 'Write any suggestion or comment for the Raqeeb team...',
        'send'           => 'Send',
        'feedback_sent'  => 'Thank you! Your feedback was sent to the Raqeeb team',
        'choose_rating'  => 'Please choose a star rating first',
        'my_feedbacks'   => 'Your previous ratings',
        'no_feedback'    => 'No ratings yet',
        'avg_rating'     => 'Average Rating',
        'new_this_month' => 'New Users This Month',
        'active_7days'   => 'Active (Last 7 Days)',
        'total_logins'   => 'Total App Usage',
        'signups_chart'  => 'Sign-ups in the Last 6 Months',
        'ratings_dist'   => 'Ratings Distribution',
        'alerts_ratio'   => 'Alert Types',
        'top_cars'       => 'Most Registered Cars',
        'privacy_note'   => 'Statistics are aggregated and never show user data or locations, to protect user privacy',
        'last_login'     => 'Last Login',
        'never'          => 'Never',
        'reviews'        => 'ratings',
        'no_data'        => 'No data yet',

        // Password recovery
        'forgot_link'    => 'Forgot password?',
        'forgot_title'   => 'Reset Password | Raqeeb',
        'forgot_head'    => 'Reset Password',
        'forgot_sub'     => 'Enter your email and answer your security question',
        'next'           => 'Next',
        'security_q'     => 'Security Question',
        'security_a'     => 'Answer',
        'security_a_ph'  => 'Type your answer',
        'choose_q'       => 'Choose a security question',
        'security_hint'  => 'Used to recover your password if you forget it',
        'sq1'            => 'What was the name of your first school?',
        'sq2'            => 'What is your favorite city?',
        'sq3'            => 'What is the name of your childhood best friend?',
        'sq4'            => 'What was the name of your first pet?',
        'confirm_password' => 'Confirm Password',
        'reset_btn'      => 'Change Password',
        'email_not_found'=> 'This email is not registered',
        'no_question'    => 'This account has no security question. Contact support: support@raqeeb.sa',
        'wrong_answer'   => 'Incorrect answer',
        'pass_mismatch'  => 'Passwords do not match',
        'pass_short'     => 'Password must be at least 6 characters',
        'too_many'       => 'Too many wrong attempts, please try again later',
        'reset_success'  => 'Password changed successfully! You can sign in now',
        'back_login'     => '← Back to Login',
    ],
];

// دالة تجيب النص حسب اللغة
function t($key) {
    global $texts, $lang;
    return $texts[$lang][$key] ?? $key;
}

// دالة لعرض نوع التنبيه بلغة الموقع
function alert_type($type) {
    global $texts, $lang;
    return $texts[$lang]['type_' . $type] ?? $type;
}

// زر تغيير اللغة (يحافظ على باقي الرابط مثل ?filter=)
function lang_url() {
    global $other_lang;
    $params = $_GET;
    $params['lang'] = $other_lang;
    return '?' . http_build_query($params);
}
?>
