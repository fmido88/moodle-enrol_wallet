<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Strings for component 'enrol_wallet', language 'ar'.
 *
 * @package    enrol_wallet
 * @copyright  2023 Mo Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['MWC'] = 'عملات المحفظة';

$string['activeonly'] = 'النشطة فقط';
$string['addbundle'] = 'إضافة قيمة شحن سريع';
$string['addbundle_help'] = 'إضافة قيمة شحن سريع مرتبطة بقاعدة الخصم المشروط هذه.';
$string['agreepolicy_label'] = 'أوافق على سياسة استرداد الأموال اليدوية.';
$string['allowmultiple'] = 'عدد الحالات المسموح بها';
$string['allowmultiple_help'] = 'حدد عدد المثيلات المسموح بها في المقرر الدراسي الواحد، 0 يعني أنه غير محدود.';
$string['geoexternaliplookup'] = 'السماح بالبحث الخارجي عن الموقع الجغرافي عبر IP';
$string['geoexternaliplookup_desc'] = 'عند التفعيل، في حال عدم وجود متغير GeoIP موثوق من الخادم أو البروكسي، يتم إرسال عنوان IP للزائر عبر HTTPS إلى خدمة ipwho.is لتحديد الدولة. معطّل افتراضياً لحماية الخصوصية وسرعة الصفحة.';
$string['geotrustproxyheaders'] = 'الوثوق برؤوس HTTP للوكيل العكسي (GeoIP)';
$string['geotrustproxyheaders_desc'] = 'فعّل هذا الخيار فقط إذا كان الموقع يعمل خلف وكيل عكسي أو CDN موثوق (مثل Cloudflare) يعيد كتابة رؤوس مثل CF-IPCountry و X-Forwarded-For.';
$string['hidecheaperinstances'] = 'إخفاء طرق التسجيل الأكثر تكلفة';
$string['hidecheaperinstances_desc'] = 'في حال التفعيل، سيتم إخفاء طرق التسجيل بالمحفظة الأعلى تكلفة في نفس المقرر إذا توفرت طريقة تسجيل أخرى أقل تكلفة.';

$string['pricingcardsettings'] = 'إعدادات بطاقة الأسعار (جدول الأسعار)';
$string['cardbadge'] = 'شارة / شريط التميز';
$string['cardbadge_help'] = 'نص اختياري يظهر كشارة مميزة أعلى بطاقة الخطة (مثل: "الأكثر طلباً"، "الأفضل قيمة"، "وفر 30%").';
$string['cardcolor'] = 'لون تمييز البطاقة';
$string['cardcolor_help'] = 'اختر لون التمييز لهذه الخطة.';
$string['color_default'] = 'الافتراضي (لون القالب)';
$string['color_primary'] = 'أزرق كلاسيكي (#0d6efd)';
$string['color_success'] = 'أخضر متميز (#198754)';
$string['color_purple'] = 'بنفسجي ملكي (#6f42c1)';
$string['color_orange'] = 'برتقالي مشرق (#fd7e14)';
$string['color_cyan'] = 'سماوي (#0dcaf0)';
$string['color_dark'] = 'داكن أنيق (#212529)';
$string['cardfeatures'] = 'تفاصيل الخطة والمميزات';
$string['cardfeatures_help'] = 'أدخل تفاصيل ومميزات الخطة (مثل صلاحية أسبوعين، 5 اختبارات، واجبين). يمكنك استخدام القوائم النقطية والتنسيق الغني HTML، وستتحول القوائم تلقائياً إلى بنود مميزة بعلامات صح.';
$string['mostpopular'] = 'الأكثر طلباً';
$string['chooseplan'] = 'اختيار الخطة';
$string['defaultfeature_access'] = 'وصول فوري وشامل لجميع محتويات ودروس المقرر';
$string['period_lifetime'] = 'وصول دائم (مدى الحياة)';
$string['period_year'] = 'اشتراك لمدة سنة';
$string['period_years'] = 'اشتراك لمدة {$a} سنوات';
$string['period_month'] = 'اشتراك لمدة شهر';
$string['period_months'] = 'اشتراك لمدة {$a} أشهر';
$string['period_days'] = 'اشتراك لمدة {$a} يوم';
$string['pricingtableheading'] = 'إعدادات جدول الأسعار';
$string['pricingtableheading_desc'] = 'تخصيص مظهر جدول الأسعار الحديث في صفحات التسجيل بالمقررات.';
$string['enablepricingtable'] = 'تمكين بطاقات الأسعار الحديثة';
$string['enablepricingtable_desc'] = 'في حال التفعيل، ستظهر خيارات التسجيل المختلفة بالمحفظة كبطاقات أسعار احترافية جنباً إلى جنب للمقارنة.';
$string['pricingtabletitle'] = 'عنوان جدول الأسعار';
$string['pricingtabletitle_desc'] = 'عنوان مخصص يظهر أعلى بطاقات الأسعار (اتركه فارغاً للافتراضي).';
$string['defaultpricingtabletitle'] = 'اختر خطة الاشتراك المناسبة لك';
$string['pricingtablesubtitle'] = 'وصف جدول الأسعار';
$string['pricingtablesubtitle_desc'] = 'نص توضيحي فرعي يظهر أسفل العنوان الرئيسي.';
$string['pricingtabledefaultcolor'] = 'اللون الافتراضي لتمييز البطاقات';
$string['pricingtabledefaultcolor_desc'] = 'اللون الافتراضي المستخدم للبطاقات التي لم يتم تحديد لون مخصص لها.';
$string['privacy:metadata:geo_ip_lookup'] = 'عند تفعيل البحث الخارجي عن الموقع الجغرافي، يتم إرسال عنوان IP الخاص بالزائر إلى ipwho.is لتحديد الدولة لتطبيق التسعير الإقليمي.';
$string['privacy:metadata:geo_ip_lookup:ipaddress'] = 'عنوان IP الخاص بالمستخدم المرسل إلى ipwho.is.';
$string['regionnotallowed'] = 'خطة التسعير هذه غير متاحة لمنطقتك.';
$string['showwalletbalance'] = 'إظهار رصيد محفظة المستخدم';
$string['showwalletbalance_desc'] = 'إظهار شريط علوي يوضح الرصيد الحالي للمستخدم في المحفظة مع زر شحن سريع.';
$string['enablegeopricing'] = 'تمكين التسعير الإقليمي التلقائي حسب الدولة';
$string['enablegeopricing_desc'] = 'في حال التفعيل، سيتم الكشف التلقائي عن دولة الزائر وعرض باقات الأسعار المخصصة لبلده.';
$string['showcountryswitcher'] = 'إظهار مبدّل المناطق/الدول';
$string['showcountryswitcher_desc'] = 'في حال التفعيل وتوفر باقات لدول متعددة، سيظهر زر تبديل أنيق يسمح للزوار باختيار منطقتهم يدوياً.';
$string['countryswitcher_access'] = 'إمكانية ظهور مبدّل الدولة/المنطقة';
$string['countryswitcher_access_desc'] = 'اختر من يمكنه رؤية شريط تبديل الدولة في صفحات التسجيل بالمقررات.';
$string['countryswitcher_hidden'] = 'مخفي للجميع (كشف تلقائي إلزامي 100%)';
$string['countryswitcher_admins'] = 'للمديرين والمدربين فقط (وضع المعاينة والاختبار)';
$string['countryswitcher_all'] = 'مرئي لجميع المستخدمين';
$string['defaultfallbackregion'] = 'المنطقة الافتراضية الاحتياطية';
$string['defaultfallbackregion_desc'] = 'المنطقة الرئيسية المستخدمة عند تعذر تحديد الدولة من عنوان IP (مثل بيئات التطوير المحلية localhost).';
$string['admin_preview'] = 'معاينة تجريبية للمدير';
$string['targetregion'] = 'المنطقة أو الدولة المستهدفة';
$string['targetregion_help'] = 'اختر الدولة أو المنطقة المستهدفة لخطة الأسعار هذه. سيشاهد الزوار من هذه المنطقة هذه الخطة تلقائياً، أو يمكنهم التبديل إليها يدوياً.';
$string['region_global'] = '🌐 دولي / جميع الدول (الافتراضي)';
$string['region_egypt'] = '🇪🇬 مصر (EGP)';
$string['region_gulf'] = '🇸🇦 السعودية والخليج (SAR)';
$string['selectcountry'] = 'الدولة / المنطقة';
$string['switchregion'] = 'تغيير المنطقة';
$string['enrolselfbutton'] = 'التسجيل برصيد المحفظة';
$string['couponcode'] = 'رمز الكوبون';
$string['allusers'] = 'المعاملات لجميع المستخدمين المحددين';
$string['alreadyenroled'] = 'لقد قمت بالتسجيل بالفعل في هذه المقرر، ربما انتهى وقتك أو تم تعليقك <br> اتصل بالمساعد الفني أو TS لمزيد من المساعدة';
$string['amount'] = 'المبلغ';
$string['applycoupon'] = 'تطبيق الكوبون';
$string['applycoupon_help'] = 'قم بتطبيق رمز الكوبون للحصول على خصم أو الحصول على قيمة ثابتة لشحن محفظتك.<br>إذا كانت قيمة الكوبون ثابتة وأكبر من رسوم المقرر، فسيتم تسجيلك.';
$string['availability_form_desc'] = 'لاحظ أن بعض قيود الإتاحة تعتمد على أنشطة هذا المقرر، مثل إكمال النشاط أو الدرجة. ولإتاحة الاختيار من مقررات أخرى، يمكن حاليًا زيادة عدد المقررات المطلوبة واختيار كل المقررات اللازمة ثم حفظ النموذج، وعند العودة إليه مرة أخرى ستكون كل الخيارات المطلوبة من هذه المقررات متاحة.';
$string['availability_plugins'] = 'إضافات تقييد الوصول';
$string['availability_plugins_desc'] = 'اختر من هنا إضافات تقييد الوصول المناسبة لاحتياجك فقط، لمنع منشئ المقرر من إضافة قيود غير مناسبة.';
$string['availablebalance'] = 'الرصيد المتاح:';
$string['awardalreadygiven'] = 'تم منح مكافأة هذه الدورة من قبل.';
$string['awardcreteria'] = 'شرط الحصول على الجائزة';
$string['awardcreteria_help'] = 'تعمل الجوائز  عندما يكمل الطالب المقرر. ما هي نسبة العلامة الكاملة التي يحصل عليها الطالب إذا تجاوزها؟';
$string['awardingdesc'] = 'يحصل المستخدم على جائزة بقيمة {$a->amount} في المقرر {$a->courseshortname} للحصول على {$a->usergrade} من {$a->maxgrade}';
$string['awards'] = 'برنامج الجوائز';
$string['awards_help'] = 'تمكين أو تعطيل برنامج الجوائز في هذه المقرر';
$string['awardsalter'] = 'تغيير الجوائز';
$string['awardsalter_help'] = 'تغيير حالة برنامج الجوائز';
$string['awardssite'] = 'تمكين الجوائز';
$string['awardssite_help'] = 'تمكين قدرة منشئ المقرر على تعيين الجوائز للمقرر.';
$string['awardvalue'] = 'قيمة الجائزة';
$string['awardvalue_help'] = 'كم حصل الطالب على كل درجة فوق الشرط؟';

$string['balance'] = 'الرصيد';
$string['balance_after'] = 'الرصيد بعد';
$string['balance_before'] = 'الرصيد قبل';
$string['balance_reset_desc'] = 'تصفير رصيد المستخدم.';
$string['balances'] = 'الأرصدة';
$string['balances_help'] = 'كم يملك كل مستخدم الآن في الرصيد الرئيسي وفي كل تصنيف.';
$string['borrow'] = 'رصيد الاقتراض';
$string['borrow_desc'] = 'قم بتمكين وتعيين الشرط لجعل المستخدمين الموثوقين قادرين على التسجيل في المقررات دون أن يكون لديهم رصيد كافٍ، ويصبح رصيدهم سلبيًا ويتعين عليهم إعادة شحن المحفظة لدفع ثمنها لاحقًا.';
$string['borrow_enable'] = 'تمكين الاقتراض';
$string['borrow_enable_help'] = 'في حالة التمكين، سيتمكن الطلاب المستوفون للشروط من التسجيل في المقررات حتى مع وجود رصيد غير كافي.';
$string['borrow_period'] = 'فترة المعاملات الخاصة بالاقتراض.';
$string['borrow_period_help'] = 'الفترة التي يقوم فيها المستخدم بإجراء العدد السابق من المعاملات ليكون مؤهلاً للاقتراض.';
$string['borrow_trans'] = 'معاملات الاقتراض';
$string['borrow_trans_help'] = 'عدد المعاملات الائتمانية المطلوبة خلال فترة زمنية معينة، لذا سيكون المستخدم مؤهلاً لاقتراض الرصيد.';
$string['bulk_instancesno'] = 'لم يتم إنشاء أو تحديث أي مثيلات';
$string['bulk_instancesyes'] = 'تم تحديث نسخ التسجيل {$a->updated} وتم إنشاء {$a->created}.';
$string['bulkbalance'] = 'تغيير أرصدة عدة مستخدمين';
$string['bulkbalance_after'] = 'الرصيد بعد العملية';
$string['bulkbalance_amount'] = 'المبلغ لكل مستخدم';
$string['bulkbalance_before'] = 'الرصيد قبل العملية';
$string['bulkbalance_changed'] = 'المستخدمون الذين سيتغير رصيدهم';
$string['bulkbalance_confirm'] = 'هل تريد تغيير رصيد {$a} من المستخدمين الآن؟ راجع القائمة أعلاه أولا.';
$string['bulkbalance_donecredit'] = 'عدد من تغير رصيدهم: {$a->count}. إجمالي المبلغ المضاف: {$a->total}.';
$string['bulkbalance_donedebit'] = 'عدد من تغير رصيدهم: {$a->count}. إجمالي المبلغ المخصوم: {$a->total}.';
$string['bulkbalance_expired'] = 'هذا الطلب استُخدم من قبل أو انتهت صلاحيته، لذلك لم يتم تنفيذه مرة أخرى. راجع النتيجة أو المعاملات قبل المحاولة مرة أخرى.';
$string['bulkbalance_extra'] = 'يشمل {$a} أضافتها قواعد الخصم';
$string['bulkbalance_extraeach'] = 'يشمل {$a} لكل مستخدم أضافتها قواعد الخصم';
$string['bulkbalance_failed'] = 'لم تنجح العملية';
$string['bulkbalance_help'] = 'أضف أو اخصم نفس المبلغ لعدد يصل إلى 500 مستخدم، أو لكل أعضاء مجموعة شاملة. سترى معاينة قبل أي تغيير.';
$string['bulkbalance_invalidcategory'] = 'لا يمكن استخدام هذا التصنيف.';
$string['bulkbalance_invalidcohort'] = 'لا يمكن استخدام هذه المجموعة.';
$string['bulkbalance_nochange'] = 'لن يتغير رصيد أي مستخدم.';
$string['bulkbalance_note'] = 'ملاحظة';
$string['bulkbalance_notsaved'] = 'لم يتم حفظ المعاملة.';
$string['bulkbalance_nousers'] = 'اختر مستخدما واحدا على الأقل، أو مجموعة بها أعضاء.';
$string['bulkbalance_preview'] = 'معاينة';
$string['bulkbalance_reason'] = 'السبب';
$string['bulkbalance_reason_help'] = 'يتم حفظه مع كل معاملة، ويمكن للمستخدمين قراءته.';
$string['bulkbalance_skip_balance'] = 'الرصيد غير كاف';
$string['bulkbalance_skip_deleted'] = 'المستخدم محذوف';
$string['bulkbalance_skip_guest'] = 'المستخدم الضيف';
$string['bulkbalance_skip_nouser'] = 'المستخدم غير موجود';
$string['bulkbalance_skip_suspended'] = 'المستخدم موقوف';
$string['bulkbalance_skipped'] = 'تم تخطيهم';
$string['bulkbalance_toomany'] = 'تم اختيار {$a->count} مستخدم، والحد الأقصى {$a->max} في المرة الواحدة.';
$string['bulkbalance_totalcredit'] = 'إجمالي المبلغ الذي سيضاف';
$string['bulkbalance_totaldebit'] = 'إجمالي المبلغ الذي سيخصم';
$string['bulkeditor'] = 'تعديل تسجيلات المستخدمين في عدة مقررات';
$string['bulkeditor_help'] = 'غيّر تسجيلات كل المستخدمين في المقررات التي تختارها: الحالة وتاريخ البداية والنهاية. يغيّر هذا التسجيلات وليس سعر المقرر.';
$string['bulkfolder'] = 'المحفظة';
$string['bundle_desc'] = 'وصف قيمة الشحن السريع';
$string['bundle_desc_help'] = 'أضف وصفًا لقيمة الشحن السريع هذه (مثلًا: يكفي 11 مقررًا بسعر 9).';
$string['bundle_pay'] = 'ادفع';
$string['bundle_receive'] = 'تحصل على';
$string['bundle_save'] = 'توفر';
$string['bundle_validin'] = 'للاستخدام في:';
$string['bundle_value'] = 'قيمة الشحن السريع';
$string['bundle_value_error'] = 'يجب أن تكون قيمة الشحن السريع أكبر من أو تساوي قيمة الشرط.';
$string['bundle_value_help'] = 'يجب أن تكون هذه القيمة أكبر من أو تساوي قيمة الشرط. وتأكد أيضًا من أنها القيمة قبل الخصم.';

$string['cachedef_balance'] = 'تخزين بيانات عن رصيد المستخدم';
$string['cachedef_coupon'] = 'تخزين بيانات عن الكوبونات';
$string['cachedef_offers'] = 'بيانات العروض المخزنة مؤقتًا';
$string['cannotdeductbalance'] = 'لا يمكن خصم الرصيد بسبب حدوث خطأ. الرجاء المحاولة مرة أخرى وإذا كانت المشكلة لا تزال موجودة، فاتصل بدعم الموقع.';
$string['canntenrol'] = 'التسجيل معطل أو غير نشط';
$string['canntenrolearly'] = 'لا يمكنك التسجيل بعد؛ يبدأ التسجيل في {$a}.';
$string['canntenrollate'] = 'لا يمكنك التسجيل بعد الآن، منذ انتهاء التسجيل في {$a}.';
$string['cashback'] = 'كاشباك';
$string['cashback_desc'] = 'سوف تحصل على {$a}% كاشباك لكل مرة تشتري محاضرة بإستخدام المحفظة.';
$string['cashbackdesc'] = 'تمت الإضافة عن طريق الاسترداد النقدي بسبب التسجيل في {$a}';
$string['cashbackenable'] = 'تمكين الاسترداد النقدي';
$string['cashbackenable_desc'] = 'عندما يتم تمكين هذا، سيحصل الطالب على نسبة مئوية من مبلغ الاسترداد النقدي في كل مرة يستخدم فيها المحفظة لشراء مقرر تدريبية.';
$string['cashbackpercent'] = 'النسبة المئوية لمبلغ الاسترداد النقدي';
$string['cashbackpercent_help'] = 'النسبة المئوية للمبلغ المسترد للمحفظة من المبلغ المدفوع بواسطة رصيد المحفظة.';
$string['catbalance'] = 'رصيد التصنيف';
$string['catbalance_desc'] = 'عند التمكين، يمكن تحديد رصيد لكل تصنيف على حدة، ولا يُستخدم إلا في هذا التصنيف، مع بقاء رصيد للموقع يمكن استخدامه في أي مكان.';
$string['category_options'] = 'الفئة';
$string['category_options_help'] = 'مثل الكوبونات الثابتة إلا أنها محظورة للاستخدام إلا في الفئة المختارة';
$string['categorycoupon'] = 'كوبون الفئة';
$string['categorycoupondisabled'] = 'كوبونات الفئات غير مفعلة.';
$string['ch_result_after'] = '<p>الرصيد بعد العملية: <b>{$a}</b></p>';
$string['ch_result_before'] = '<p>الرصيد قبل العملية: <b>{$a}</b></p>';
$string['ch_result_error'] = '<p style = "text-align: center;"><b> ERROR <br>{$a}<br> برجاء العودة وإعادة المحاولة</b></p>';
$string['ch_result_info_balance'] = '<span style="text-align: center; width: 100%;"><h5>
المستخدم: {$a->userfull} لديه رصيد {$a->before}
</h5></span>';
$string['ch_result_info_charge'] = '<span style="text-align: center; width: 100%;">
<h5>المستخدم: {$a->userfull} الأن لديه رصيد {$a->after} بعد محاسبته بـ {$a->after_before}...</h5>
</span>';
$string['ch_result_negative'] = '<p><b>هذاالمستخدم لديه رصيد بالسالب</b></p>';
$string['characters'] = 'الأحرف في الكود.';
$string['characters_help'] = 'اختر نوع الأحرف في الرموز التي تم إنشاؤها.';
$string['charge'] = 'الشحن';
$string['charger_credit_desc'] = 'شحن يدوي بواسطة {$a}';
$string['charger_debit_desc'] = '(خصم يدوي بواسطة {$a})';
$string['charger_debit_err'] = 'القيمة ({$a->value}) أكبر من رصيد المستخدم ({$a->before}) ';
$string['charger_invalid_operation'] = 'عملية غير صالحة.';
$string['charger_nouser'] = 'لم يتم تحديد مستخدم';
$string['charger_novalue'] = 'لم يتم إدخال قيمة صالحة.';
$string['charging_value'] = 'قيمة الشحن: ';
$string['chargingoperation'] = 'العملية';
$string['chargingoptions'] = 'إضافة أو خصم رصيد';
$string['chargingoptions_help'] = 'أضف رصيدًا إلى محفظة مستخدم واحد، أو اخصم منها، أو قم بتصفيرها. سترى ما سيحدث وتؤكده قبل أي تغيير.';
$string['chargingvalue'] = 'القيمة';
$string['checkbalancestask'] = 'مطابقة الأرصدة مع المعاملات';
$string['checkout'] = 'سيتم خصم {$a->credit_cost} {$a->currency} من رصيدك البالغ {$a->user_balance} {$a->currency}.';
$string['checkout_borrow'] = 'مطلوب {$a->credit_cost} {$a->currency} للتسجيل، سيتم خصم رصيدك {$a->user_balance} {$a->currency} واقتراض {$a->borrow}.';
$string['checkout_borrow_discounted'] = 'مطلوب <del>{$a->credit_cost} {$a->currency}</del> {$a->after_discount} {$a->currency} للتسجيل، سيتم خصم رصيدك {$a->user_balance} {$a->currency} واقتراض {$a->borrow}.';
$string['checkout_discounted'] = 'سيتم خصم <del>{$a->credit_cost} {$a->currency}</del> {$a->after_discount} {$a->currency} من رصيدك البالغ {$a->user_balance} {$a->currency}.';
$string['cleanupwalletitemstask'] = 'إزالة السجلات المتبقية من بنود المحفظة';
$string['clear_filter'] = 'مسح عوامل التصفية';
$string['cleardebt'] = 'إلغاء المديونية';
$string['cleardebt_desc'] = 'ألغى {$a->user} المديونية: {$a->reason}';
$string['cleardebt_done'] = 'تم إلغاء مديونية قدرها {$a}.';
$string['cleardebt_explain'] = 'على هذا المستخدم {$a} في الرصيد الرئيسي. الإلغاء يجعل الرصيد الرئيسي صفرا، ولا تتغير أرصدة التصنيفات.';
$string['cleardebt_nodebt'] = 'لا توجد مديونية على هذا المستخدم.';
$string['cohortnonmemberinfo'] = 'فقط أعضاء المجموعة \' {$a} \' يمكنهم التسجيل.';
$string['cohortonly'] = 'أعضاء المجموعة النموذجية فقط';
$string['cohortonly_help'] = 'قد يقتصر التسجيل على أعضاء مجموعة محددة فقط. لاحظ أن تغيير هذا الإعداد ليس له أي تأثير على التسجيلات الحالية.';
$string['condition'] = 'شرط';
$string['conditionaldiscount'] = 'الخصم المشروط';
$string['conditionaldiscount_apply'] = 'الخصومات المشروطة';
$string['conditionaldiscount_apply_help'] = 'تمكين الخصم المشروط للموقع بأكمله';
$string['conditionaldiscount_condition'] = 'شروط تطبيق الخصم';
$string['conditionaldiscount_condition_help'] = ' لن يتم تطبيق الخصومات إلا إذا تم تحصيل رسوم من محفظة المستخدم بأكثر من أو تساوي القيمة المدخلة هنا.';
$string['conditionaldiscount_desc'] = 'شحن المحفظة بسبب الخصومات المشروطة بمقدار {$a->rest} لشحن المحفظة لأكثر من {$a->condition}';
$string['conditionaldiscount_link_desc'] = 'إضافة أو تعديل أو حذف قواعد الخصم المشروط';
$string['conditionaldiscount_link_desc_help'] = 'خصومات للمستخدمين الذين يشحنون بمبلغ معين أو أكثر، للموقع كله أو لتصنيف واحد.';
$string['conditionaldiscount_percent'] = 'النسبة المئوية لمبلغ الخصم';
$string['conditionaldiscount_percent_help'] = 'يتم إضافة هذه النسبة إلى المستخدمين. (يطبق فقط لشحن المحفظة)<br>
ملاحظة مهمة: إذا اختار المستخدم تعبئة المحفظة بمقدار 400 وتم ضبط نسبة الخصم على 15%، فسيدفع المستخدم 340 فقط ثم سيتم إضافة 60 تلقائيًا.';
$string['conditionaldiscount_percentage'] = 'النسبة المئوية';
$string['conditionaldiscount_timefrom'] = 'متاح بعد';
$string['conditionaldiscount_timefrom_help'] = 'متاح بعد التاريخ المحدد، وقبله لا يكون الشرط قابلاً للتطبيق .';
$string['conditionaldiscount_timeto'] = 'متاح حتى';
$string['conditionaldiscount_timeto_help'] = 'متاح حتى التاريخ المحدد، وبعد ذلك التاريخ لم يعد الشرط قابلاً للتطبيق.';
$string['confirm_additional_credit'] = '<strong> بالإضافة إلى {$a} نتيجة للخصم المتاح.</strong>';
$string['confirm_credit'] = 'أنت على وشك إضافة مبلغ {$a->amount} إلى <strong>محفظة {$a->category}</strong> للمستخدم {$a->name} الذي لديه بالفعل رصيد {$a->balance} صالح فيها.';
$string['confirm_debit'] = 'أنت على وشك خصم مبلغ {$a->amount} من المستخدم {$a->name} في <strong>رصيد {$a->category}</strong>، ورصيده الحالي الصالح للاستخدام في {$a->category} هو {$a->balance}. الرصيد بعد العملية ينبغي أن يكون {$a->after}';
$string['confirm_enrol_confirm'] = 'أنت على وشك التسجيل في المقرر <strong>{$a->course}</strong>. <br>
هذا يتطلب خصم <strong>{$a->cost} {$a->currency}</strong> من رصيدك. <br>
رصيدك الحالي هو {$a->balance}<br>
<p>{$a->policy}</p>
<strong> لا يمكن التراجع عن هذه العملية.<br>
هل أنت متأكد؟</strong>';
$string['confirm_enrol_error'] = 'دخول خاطئ لصفحة الإنضمام للكورس.';
$string['confirm_negative'] = '<b>تحذير رصيد بالسالب:</b> رصيد المستخدم سيصبح بالسالب بعد هذه العملية.';
$string['confirm_reset'] = 'أنت على وشك تصفير كل أرصدة {$a->name}. الرصيد الآن هو {$a->balance}.';
$string['confirmbulkdeleteenrolment'] = 'هل أنت متأكد من رغبتك في حذف تسجيلات المستخدم هذه؟';
$string['confirmdeletecoupon'] = 'هل أنت متأكد من رغبتك في حذف الكوبونات ذات المعرف {$a}. هذه العملية لا رجعة فيها.';
$string['confirmedit'] = 'تأكيد التحرير';
$string['confirmpayment'] = 'تأكيد الدفع بقيمة {$a->value} {$a->currency}. لاحظ أن: الضغط على نعم يعني موافقتك على سياسة استرداد الأموال.<br> {$a->policy}';
$string['confirmpayment_discounted'] = 'تأكيد دفع <del>{$a->before} {$a->currency}</del> {$a->value} {$a->currency}. لاحظ أن الضغط على نعم يعني موافقتك على سياسة استرداد الأموال.<br> {$a->policy}';
$string['correct'] = 'التراجع عن معاملة أو إلغاء مديونية';
$string['correct_help'] = 'تراجع عن إضافة أو خصم تم يدويًا، أو أسقط الدين عن مستخدم. تبقى المعاملة القديمة، وتُضاف معاملة جديدة تعكسها.';
$string['coupon_applydiscount'] = 'لقد حصلت الآن على خصم بنسبة {$a}%';
$string['coupon_applyerror'] = 'خطأ: رمز الكوبون غير صالح: <br> {$a}';
$string['coupon_applyfilter'] = 'تطبيق الفلتر';
$string['coupon_applyfixed'] = 'تم تطبيق رمز الكوبون بنجاح بقيمة {$a->value} {$a->currency}.';
$string['coupon_applynocourse'] = 'حدث خطأ أثناء تطبيق الكوبون، لم يتم العثور على المقرر.';
$string['coupon_applynothere'] = 'لا يمكن تطبيق كوبون الخصم هنا.';
$string['coupon_applynothere_category'] = 'لا يمكن تطبيق هذا الكوبون هنا لأنه مخصص للاستخدام في تصنيف: {$a} فقط.';
$string['coupon_applynothere_course'] = 'لا يمكن تطبيق هذا الكوبون هنا. يمكن تطبيقه في أحد هذه المقررات فقط:<br> {$a}';
$string['coupon_applynothere_discount'] = 'لا يمكن إستخدام كوبون الخصم هنا.';
$string['coupon_applynothere_enrol'] = 'لا يمكن إستخدام كوبونات التسجيل في المحاضرات هنا. برجاء إستخدامه في صفحة دخول المقرر';
$string['coupon_cat_notsufficient'] = 'قيمة هذه الكوبون غير كافية لاستخدامها في هذه المقرر.';
$string['coupon_categoryapplied'] = 'تم تطبيق الكوبون.';
$string['coupon_categoryfail'] = 'عذرًا، يمكن تطبيق هذه الكوبون فقط في هذه الفئة: {$a}';
$string['coupon_code'] = 'رمز الكوبون';
$string['coupon_code_applied'] = 'الكوبون {$a} مطبق.';
$string['coupon_code_error'] = 'الرجاء إدخال الرمز أو تحديد طريقة عشوائية';
$string['coupon_code_help'] = 'أدخل رمز الكوبون الذي تريده.';
$string['coupon_disabled'] = 'الكوبونات من نوع \'{$a}\' معطلة في هذا الموقع.';
$string['coupon_edit_title'] = 'تحرير الكوبون';
$string['coupon_empty'] = 'يرجى إدخال رمز الكوبون أولًا. يتكون الرمز من حروف إنجليزية وأرقام فقط.';
$string['coupon_enrolapplied'] = 'تم تطبيق الكوبون';
$string['coupon_enrolerror'] = 'عذرًا، يمكن تطبيق هذه الكوبون فقط في هذه المقررات:<br>{$a}';
$string['coupon_exceedusage'] = 'هذه الكوبون تتجاوز الحد الأقصى للاستخدام';
$string['coupon_exist'] = 'هذا الكوبون بالفعل موجود.';
$string['coupon_expired'] = 'انتهت صلاحية هذه الكوبون';
$string['coupon_generation'] = 'إنشاء كوبونات';
$string['coupon_generation_help'] = 'أنشئ كوبونًا واحدًا بالرمز الذي تختاره، أو عدة كوبونات عشوائية دفعة واحدة. يمكن للكوبون أن يضيف رصيدًا أو يعطي خصمًا أو يسجل المستخدم في مقرر.';
$string['coupon_generation_method'] = 'طريقة الإنشاء';
$string['coupon_generation_method_help'] = 'اختر ما إذا كنت تريد إنشاء كوبون واحدة برمز من اختيارك أو إنشاء عدد من الكوبونات العشوائية';
$string['coupon_generator_error'] = 'حدث خطأ أثناء محاولة إنشاء الكوبونات.';
$string['coupon_generator_nonumber'] = 'لم يتم تحديد عدد الكوبونات.';
$string['coupon_generator_peruser_gt_max'] = 'أقصى استخدام مسموح به لكل مستخدم يجب ألا يتجاوز الحد الأقصى لاستخدام الكوبون.';
$string['coupon_invalidid'] = 'سجل الكوبون بهذا المعرف غير موجود أو أنه لا يطابق الرمز.';
$string['coupon_invalidrecord'] = 'سجل الكوبونات معطوب.';
$string['coupon_invalidreturntype'] = 'نوع كوبون غير معروف, إما ان هناك عطل أو خطأ أثناء الإتصال أو ان الكود المستخدم خاطئ.';
$string['coupon_invalidtype'] = 'نوع الكوبون غير صالح، فقط ثابت، النسبة المئوية، التسجيل والفئة مسموح بها.';
$string['coupon_nocode'] = 'لا يوجد كود.';
$string['coupon_notexist'] = 'هذا الكوبون غير موجود.';
$string['coupon_notvalidyet'] = 'هذه الكوبون غير صالحة حتى {$a}';
$string['coupon_novalue'] = 'تعود الكوبون بدون قيمة، من المحتمل أن رمز الكوبون غير موجود';
$string['coupon_perpage'] = 'كوبونات لكل صفحة';
$string['coupon_resetusetime'] = 'إعادة الضبط المستخدمة';
$string['coupon_resetusetime_help'] = 'أعد ضبط استخدام الكوبون على الصفر.';
$string['coupon_t_code'] = 'الرمز';
$string['coupon_t_lastuse'] = 'آخر استخدام';
$string['coupon_t_timecreated'] = 'وقت الإنشاء';
$string['coupon_t_type'] = 'النوع';
$string['coupon_t_usage'] = 'الاستخدام';
$string['coupon_t_value'] = 'القيمة';
$string['coupon_table'] = 'عرض كوبونات المحفظة';
$string['coupon_table_help'] = 'كل الكوبونات بقيمها وتواريخها وعدد مرات استخدامها. يمكنك تعديلها أو حذفها أو تنزيلها هنا إذا كانت لديك الصلاحية.';
$string['coupon_throttled'] = 'تمت تجربة أكواد خاطئة كثيرة. يرجى الانتظار بضع دقائق ثم المحاولة مرة أخرى.';
$string['coupon_type'] = 'نوع الكوبونات';
$string['coupon_type_help'] = 'اختر نوع الكوبونات المراد إنشاؤها.<br>
كوبونات ذات قيمة ثابتة: تستخدم في أي مكان وتقوم بتعبئة محفظة المستخدم بقيمتها ، وفي حالة استخدامها في صفحة التسجيل، سيتم تسجيل المستخدم في المقرر إذا كانت كافية.<br>
كوبونات خصم النسبة المئوية: تستخدم للحصول على نسبة خصم على تكلفة المقرر.
كوبونات الفئة: نفس الكوبونات الثابتة باستثناء أنه لا يمكن استخدامها في أي مكان، فقط لتسجيل المستخدم في الفئة المحددة.
كوبونات المقررات: هذه الكوبونات ليس لها أي قيمة، فهي تستخدم لتسجيل المستخدمين في إحدى المقررات المختارة.';
$string['coupon_update_failed'] = 'فشل تحديث الكوبون.';
$string['coupon_update_success'] = 'تم تحديث الكوبون بنجاح.';
$string['coupon_usage'] = 'سجل استخدام الكوبونات';
$string['coupon_usage_help'] = 'من استخدم أي كوبون، ومتى، ولأي غرض.';
$string['coupon_used_up'] = 'تم استنفاد استخدامات الكوبون أثناء تطبيقك له.';
$string['coupon_usetimes'] = 'أوقات الاستخدام';
$string['coupon_value'] = 'قيمة الكوبون';
$string['coupon_value_help'] = 'قيمة الكوبون، قيمة ثابتة أو نسبة مخصومة.';
$string['couponarea'] = 'مكان استخدام الكوبون';
$string['couponarea_cm'] = 'للدخول إلى نشاط';
$string['couponarea_enrol'] = 'للتسجيل في مقرر';
$string['couponarea_section'] = 'للدخول إلى قسم من مقرر';
$string['couponarea_topup'] = 'لشحن المحفظة';
$string['couponareaname'] = 'اسم المكان';
$string['couponareanotexist'] = 'مكان استخدام الكوبون {$a->area} ذو المعرف {$a->id} غير موجود أو تم حذفه.';
$string['couponid'] = 'المعرف';
$string['coupons'] = 'الكوبونات';
$string['coupons_category_error'] = 'يجب تحديد الفئة';
$string['coupons_courseserror'] = 'يجب تحديد مقرر واحدة على الأقل.';
$string['coupons_delete_selected'] = 'حذف الكوبونات المحددة';
$string['coupons_discount_error'] = 'لا يمكن أن تتجاوز قيمة الخصم 100%';
$string['coupons_generation_success'] = 'تم إنشاء أكواد الكوبون {$a} بنجاح.';
$string['coupons_generation_taskcreated'] = 'تجري الآن في الخلفية مهمة إنشاء {$a->count} من الكوبونات، يمكن مراجعة هذا الرابط بعد قليل {$a->link}.';
$string['coupons_ids'] = 'الأرقام التعريفية للكوبونات مفصولة ب(,)';
$string['coupons_length'] = 'الطول';
$string['coupons_length_help'] = 'كم عدد الأحرف في الكوبون الواحدة';
$string['coupons_maxperuser'] = 'الحد الأقصى للاستخدام / المستخدم';
$string['coupons_maxperuser_help'] = 'كم مرة يمكن لمستخدم واحد استخدام هذه الكوبون. (0 يعني الحد الأقصى للاستخدام المسموح به)';
$string['coupons_maxusage'] = 'الحد الأقصى للاستخدام';
$string['coupons_maxusage_help'] = 'كم مرة يمكن استخدام الكوبون. (0 يعني غير محدود)';
$string['coupons_number'] = 'عدد الكوبونات';
$string['coupons_number_help'] = 'الرجاء عدم تعيين عدد كبير حتى لا يتم تحميل قاعدة البيانات بشكل زائد.';
$string['coupons_uploadcreated'] = 'تم إنشاء كوبونات {$a} بنجاح.';
$string['coupons_uploaderrors'] = 'تقوم الكوبونات {$a} بحساب الأخطاء ولم يتم تحديثها أو إنشاؤها.';
$string['coupons_uploadtotal'] = '{$a} من إجمالي الكوبونات في الملف.';
$string['coupons_uploadupdated'] = 'تم تحديث الكوبون {$a} بنجاح.';
$string['coupons_valueerror'] = 'القيمة المطلوبة';
$string['couponsall'] = 'السماح لجميع الأنواع';
$string['couponsdeleted'] = 'تم حذف الكوبونات {$a} بنجاح';
$string['couponsdiscount'] = 'كوبونات الخصم فقط';
$string['couponsfixed'] = 'كوبونات ذات مبالغ ثابتة فقط';
$string['couponstype'] = 'السماح بالكوبونات';
$string['couponstype_help'] = 'اختر إما تعطيل الكوبونات أو السماح بنوع معين أو السماح للجميع.';
$string['couponusagetime'] = 'وقت الاستخدام';
$string['courses_options'] = 'المقررات';
$string['courses_options_help'] = 'اختر المقررات لتسجيل المستخدم مباشرة باستخدام هذه الكوبونات.';
$string['coursesrestriction'] = 'قيد آخر للمقرر';
$string['coursesrestriction_help'] = 'فقط المستخدمين المسجلين في أكثر من أو يساوي العدد المطلوب من المقررات المحددة يمكنهم شراء هذه المقرر.';
$string['coursesrestriction_num'] = 'عدد المقررات المطلوبة';
$string['coursesrestriction_num_help'] = 'اختر الحد الأدنى من المقررات المطلوبة التي يجب على المستخدم تسجيلها لشراء هذه المقرر باستخدام هذا المثال.';
$string['courseswithdiscounts'] = 'محاضرات بها عروض خصم';
$string['createdfrom'] = 'تم الإنشاء بعد';
$string['createdto'] = 'تم الإنشاء من قبل';
$string['credit'] = 'شحن';
$string['credit_cost'] = 'التكلفة';
$string['credit_cost_help'] = 'الرسوم التي سيتم خصمها عند التسجيل.';
$string['credit_wallet_transformation_desc'] = 'تم تحويل رصيد لمحفظتك.';
$string['csvfile'] = 'ملف CSV';
$string['csvfile_help'] = 'يتم قبول الملفات ذات الامتداد *.csv فقط';
$string['currency'] = 'العملة';
$string['currency_help'] = 'اختر عملة الدفع للمقرر.';
$string['customcurrency'] = 'العملة المخصصة';
$string['customcurrency_desc'] = 'إضافة اسم عملة مخصصة لرصيد المحفظة.<br>لاحظ أن هذا غير صالح مع استخدام بوابة الدفع الفعلية.<br>إذا تركت فارغة، فستتم إضافة عملات المحفظة إلى قائمة العملات. ';
$string['customcurrencycode'] = 'رمز العملة المخصص';
$string['customcurrencycode_desc'] = 'إضافة رمز للعملة المخصصة، يشبه الدولار الأمريكي ولكن تأكد من أن هذا الرمز غير موجود بالفعل كرمز عملة متاح في بوابات الدفع المتاحة لأنه لن يتم تجاوزه، ولكن يمكنك تجاوزه عملة محفظة Moodle (MWC).';
$string['customwelcomemessage'] = 'رسالة ترحيب مخصصة';
$string['customwelcomemessage_help'] = 'يمكن إضافة رسالة ترحيب مخصصة كنص عادي أو بتنسيق Moodle-auto، بما في ذلك علامات HTML وعلامات متعددة اللغات.

قد يتم تضمين العناصر النائبة التالية في الرسالة:

* اسم المقرر {$a->coursename}
* رابط إلى صفحة الملف الشخصي للمستخدم {$a->profileurl}
* البريد الإلكتروني للمستخدم {$a->email}
* الاسم الكامل للمستخدم {$a->fullname}';

$string['dashboard'] = 'لوحة إدارة المحفظة';
$string['dashboard_alert_coupons'] = 'كوبونات تنتهي صلاحيتها خلال {$a->days} أيام: {$a->count}';
$string['dashboard_alert_debt'] = 'إجمالي المستحق على المستخدمين ذوي الرصيد السالب: {$a}';
$string['dashboard_alert_mismatches'] = 'أرصدة لا تطابق معاملاتها: {$a->count} (آخر فحص {$a->time})';
$string['dashboard_alltransactions'] = 'كل المعاملات';
$string['dashboard_change'] = '{$a->change} مقارنة بالـ {$a->days} يومًا السابقة';
$string['dashboard_charge'] = 'إضافة أو خصم رصيد لمستخدم';
$string['dashboard_credits'] = 'المضاف في آخر {$a} يومًا';
$string['dashboard_debits'] = 'المنفق أو المخصوم في آخر {$a} يومًا';
$string['dashboard_group_balances'] = 'تعديل الأرصدة';
$string['dashboard_group_coupons'] = 'الكوبونات';
$string['dashboard_group_enrolments'] = 'التسجيلات';
$string['dashboard_group_reports'] = 'التقارير';
$string['dashboard_group_settings'] = 'الإعدادات';
$string['dashboard_latest'] = 'أحدث المعاملات';
$string['dashboard_link_desc'] = 'الأرصدة والتقارير والكوبونات والتعديلات الجماعية وقواعد الخصم موجودة في لوحة إدارة المحفظة.';
$string['dashboard_notransactions'] = 'لا توجد معاملات بعد.';
$string['dashboard_part'] = '{$a}% من الإجمالي';
$string['dashboard_refundable'] = 'الجزء القابل للاسترداد من الأرصدة';
$string['dashboard_related'] = 'صفحات ذات صلة';
$string['dashboard_total'] = 'إجمالي كل المحافظ الآن';
$string['dashboard_users'] = 'مستخدمون لديهم رصيد';
$string['dashboard_weeks'] = 'المضاف والمخصوم أسبوعيًا';
$string['datefrom'] = 'من';
$string['dateto'] = 'إلى';
$string['debit'] = 'خصم';
$string['debitdesc_course'] = 'يتم تحصيل مبلغ {$a->amount} من المستخدم مقابل التسجيل في المقرر {$a->coursename}';
$string['debitdesc_instance'] = 'المستخدم تمت محاسبته على {$a->amount} لدخوله المحاضرة (المقرر) {$a->coursename} بإستخدام وسيلة التسجيل {$a->instance}';
$string['debitdesc_user'] = 'يتم تحصيل رسوم من المستخدم بمبلغ {$a->amount} بواسطة مستخدم بالمعرف {$a->charger}';
$string['debitnegative'] = 'السماح برصيد بالسالب';
$string['default_instance'] = 'الإعدادات الافتراضية لطرق التسجيل';
$string['defaultrole'] = 'تعيين الدور الافتراضي';
$string['defaultrole_desc'] = 'اختر الدور الذي يجب تعيينه للمستخدمين أثناء التسجيل';
$string['deleteselectedusers'] = 'حذف تسجيلات المستخدم المحدد';
$string['digits'] = 'أرقام (أرقام)';
$string['discount'] = 'خصم';
$string['discount_behavior'] = 'طريقة حساب الخصومات';
$string['discount_behavior_desc'] = 'قد يستحق المستخدم أكثر من خصم أو قاعدة عروض، اختر طريقة حساب هذه الخصومات (بالتتابع، أو المجموع، أو الأكبر).<br>
* بالتتابع: يُطبق الخصم على تكلفة المقرر، ثم يُطبق الخصم التالي على القيمة الناتجة.<br>
* المجموع: تُجمع كل الخصومات معًا بحد أقصى (100%) ثم تُطبق.<br>
* الأكبر: يُطبق فقط أكبر خصم مستحق.';
$string['discount_behavior_max'] = 'تطبيق أكبر خصم';
$string['discount_behavior_sequential'] = 'تطبيق الخصومات بالتتابع';
$string['discount_behavior_sum'] = 'تطبيق مجموع الخصومات';
$string['discountcoupondisabled'] = 'كوبونات الخصم معطلة في هذا الموقع.';
$string['discounts'] = 'خصومات';
$string['discountscopouns'] = 'الخصومات والكوبونات';
$string['discountscopouns_desc'] = 'اختر ما إذا كنت تريد تطبيق نسبة الخصومات على المستخدمين باستخدام حقل ملف تعريف مخصص. <br>
وأيضًا، تطبيق كوبونات لهذا البرنامج المساعد.';

$string['discounttier_best'] = 'أفضل عرض';
$string['discounttier_off'] = 'خصم {$a}%';
$string['discounttier_pay'] = 'تدفع فقط {$a}';
$string['discounttier_receive'] = 'تحصل على {$a}';
$string['discounttier_save'] = 'توفر {$a}';
$string['display'] = 'العرض';
$string['editselectedusers'] = 'تحرير تسجيلات المستخدم المحدد';
$string['enablerefund'] = 'تمكين استرداد الأموال';
$string['enablerefund_desc'] = 'إذا لم يتم تحديده، فإن كافة الأرصدة من الآن فصاعداً ستكون غير قابلة للاسترداد، لا تنس أن توضح ذلك للمستخدمين في سياسة الاسترداد';
$string['endpoint_error'] = 'خطأ في إرجاع نقطة النهاية';
$string['endpoint_incorrect'] = 'استجابة غير صحيحة';
$string['enrol_type'] = 'نوع التسجيل';
$string['enrol_wallet'] = 'التسجيل باستخدام رصيد المحفظة';
$string['enrolcoupon'] = 'تسجيل الكوبون';
$string['enrolcoupondisabled'] = 'كوبونات الدخول المباشر للمقررات غير مفعلة في هذا الموقع.';
$string['enrolenddate'] = 'تاريخ الانتهاء';
$string['enrolenddate_help'] = 'إذا تم تمكينه، فيمكن للمستخدمين تسجيل أنفسهم حتى هذا التاريخ فقط.';
$string['enrolenddaterror'] = 'لا يمكن أن يكون تاريخ انتهاء التسجيل أقدم من تاريخ البدء';
$string['enrolfailed'] = 'تعذر إتمام التسجيل، ولم يتم خصم أي مبلغ. يرجى المحاولة مرة أخرى، والتواصل مع الدعم إذا استمرت المشكلة.';
$string['enrollmentupdated'] = 'تم تحديث التسجيل (التسجيلات)';
$string['enrolme'] = 'سجلني';
$string['enrolpage_viewed_desc'] = 'المستخدم برقم تعريفي {$a->userid} قد شاهد صفحة الدخول للمقرر ذو الرقم التعريفي id {$a->courseid}.';
$string['enrolpage_viewed_event'] = 'مشاهدة خيارات الدخول بإستخدام المحفظة.';
$string['enrolperiod'] = 'مدة التسجيل';
$string['enrolperiod_desc'] = 'المدة الافتراضية التي يكون فيها التسجيل صالحاً. إذا تم التعيين على صفر، فستكون مدة التسجيل غير محدودة افتراضيًا.';
$string['enrolperiod_help'] = 'المدة الزمنية التي يكون فيها التسجيل صالحاً، بدءاً من لحظة قيام المستخدم بالتسجيل بنفسه. في حالة التعطيل، ستكون مدة التسجيل غير محدودة.';
$string['enrolstartdate'] = 'تاريخ البدء';
$string['enrolstartdate_help'] = 'إذا تم تمكينه، فيمكن للمستخدمين تسجيل أنفسهم اعتبارًا من هذا التاريخ فصاعدًا فقط.';
$string['entervalue'] = 'الرجاء إدخال قيمة.';
$string['equalsto'] = 'يساوي';
$string['event_award'] = 'تم استلام جائزة المحفظة';
$string['event_award_desc'] = 'حصل المستخدم ذو المعرف {$a->userid} على جائزة بقيمة {$a->amount} بسبب حصوله على الدرجة {$a->grade}% في المقرر ذي المعرف {$a->courseid}';
$string['event_cashback'] = 'استرداد النقود في المحفظة';
$string['event_cashback_desc'] = 'يحصل المستخدم بالمعرف {$a->userid} على استرداد نقدي في محفظته بمبلغ({$a->amount}) بسبب دفع {$a->original} للتسجيل في المقرر بالمعرف {$a->courseid}';
$string['event_coupon'] = 'كوبون المحفظة المستخدمة';
$string['event_coupon_desc'] = 'تم استخدام الكوبون ( {$a->code} ) من قبل المستخدم ذي المعرف {$a->userid}';
$string['event_coupon_released'] = 'إرجاع استخدام كوبون المحفظة';
$string['event_coupon_released_desc'] = 'تم إرجاع استخدام واحد للكوبون ( {$a->code} ) الذي استخدمه المستخدم ذو المعرف {$a->userid}';
$string['event_newuser_gifted'] = 'إهداء مستخدم جديد';
$string['event_newuser_gifted_desc'] = 'مستخدم جديد بالمعرف {$a->userid} مُهدى بمبلغ {$a->amount} كرصيد محفظة.';
$string['event_transaction_credit_description'] = 'تم شحن رصيد محفظة المستخدم ذي المعرف {$a->relateduserid} بمبلغ {$a->amount} {$a->refundable} بواسطة المستخدم ذي المعرف {$a->userid} <br> مزيد من المعلومات: {$a->reason}';
$string['event_transaction_debit_description'] = 'تم خصم مبلغ {$a->amount} من رصيد محفظة المستخدم ذي المعرف {$a->relateduserid} بواسطة المستخدم ذي المعرف {$a->userid} <br> مزيد من المعلومات: {$a->reason}';
$string['event_transactions'] = 'حدث معاملة المحفظة';
$string['expiredaction'] = 'إجراء انتهاء صلاحية التسجيل';
$string['expiredaction_help'] = 'اختر الإجراء الذي سيتم تنفيذه عند انتهاء صلاحية تسجيل المستخدم. يرجى ملاحظة أنه تتم إزالة بعض بيانات وإعدادات المستخدم من المقرر أثناء إلغاء التسجيل في المقرر.';
$string['expirymessageenrolledbody'] = 'عزيزي {$a->user}،
<br>
هذا إشعار بأن تسجيلك في المقرر \' {$a->course} \' سينتهي في {$a->timeend}.
<br>
إذا كنت بحاجة إلى مساعدة، يرجى الاتصال بـ {$a->enroller}.';
$string['expirymessageenrolledsubject'] = 'إشعار انتهاء التسجيل';
$string['expirymessageenrollerbody'] = 'ستنتهي صلاحية التسجيل في المقرر \'{$a->course}\' خلال {$a->threshold} للمستخدمين التاليين:
<br>
{$a->users}
لتمديد فترة تسجيلهم، اذهب إلى {$a->extendurl}';
$string['expirymessageenrollersubject'] = 'إشعار انتهاء التسجيل';

$string['filter_coupons'] = 'كوبونات التصفية';
$string['filter_transaction'] = 'معاملات التصفية';
$string['fixedcoupondisabled'] = 'الكوبونات ذات القيمة الثابتة معطلة في هذا الموقع.';
$string['fixeddiscountcoupon'] = 'كوبون خصم بمبلغ ثابت';
$string['fixedvaluecoupon'] = 'كوبون ذات قيمة ثابتة';
$string['freecourses'] = 'مقررات مجانية';
$string['freegift'] = 'هدية مجانية';
$string['freegifts'] = 'الهدايا المجانية';
$string['frontpageoffers'] = 'رابط صفحة العروض في قائمة الصفحة الرئيسية';
$string['frontpageoffers_desc'] = 'إضافة رابط إلى صفحة العروض في قائمة التنقل بالصفحة الرئيسية.';

$string['generalenrolsetting'] = 'الإعدادات العامة للإضافة.';
$string['giftdesc'] = 'مستخدم جديد بالمعرف {$a->userid} في {$a->time} حصل على هدية بقيمة {$a->amount} في محفظته.';
$string['giftvalue'] = 'قيمة هدية المستخدمين الجدد';
$string['giftvalue_help'] = 'القيمة التي ستتم إضافتها إلى محفظة المستخدمين الجدد.';
$string['greaterthan'] = 'أكبر من';
$string['greaterthanorequal'] = 'أكبر من أو يساوي';
$string['guestnousecoupons'] = 'لا يمكن للضيوف استخدام الكوبونات.';

$string['insufficient_balance'] = 'رصيد محفظتك غير كافٍ للتسجيل. مطلوب {$a->cost_before} {$a->currency}، ورصيدك هو {$a->user_balance} {$a->currency}.';
$string['insufficient_balance_discount'] = 'رصيد محفظتك غير كافٍ للتسجيل. مطلوب <del>{$a->cost_before} {$a->currency}</del> {$a->cost_after} {$a->currency}، ورصيدك هو {$a->user_balance} {$a->currency}.';
$string['insufficientbalance'] = 'عذراً، ليس لديك رصيد كافي لهذه العملية. أنت بحاجة إلى {$a->amount} بينما لديك فقط {$a->balance}';
$string['invalidcoupon_operation'] = 'عملية كوبون غير صالحة، قد يتم تعطيل نوع الكوبون هذا في هذا الموقع أو في حالة التكوين غير الصالح.';
$string['invalidcouponcategory'] = 'سجل الكوبون غير صالح. لم يتم تحديد تصنيف أو أن التصنيف غير مفعل.';
$string['invalidcouponcourse'] = 'سجل الكوبون غير صالح. لم يتم تحديد مقرر أو تصنيف.';
$string['invalidfixeddiscountcoupon'] = 'استخدام غير صالح لكوبون خصم بمبلغ ثابت.';
$string['invalidoffersetop'] = 'عملية غير صالحة لمجموعة العروض.';
$string['invalidpercentcoupon'] = 'القيمة غير صالحة لنسبة الكوبون، لا يمكن أن تتجاوز 100.';
$string['invalidvalue'] = 'قيمة غير صالحة، الرجاء إدخال قيمة صالحة.';
$string['inyourwallet'] = 'في محفظتك.';

$string['longtimenosee'] = 'إلغاء التسجيل غير النشط بعد';
$string['longtimenosee_help'] = 'إذا لم يتمكن المستخدمون من الوصول إلى المقرر لفترة طويلة، فسيتم إلغاء تسجيلهم تلقائيًا. تحدد هذه المعلمة هذا الحد الزمني.';
$string['lowbalancenotice'] = 'تمكين إشعار الرصيد المنخفض';
$string['lowbalancenotification'] = 'رصيد المحفظة منخفض<br>رصيدك هو {$a}.';
$string['lowbalancenotify'] = 'إشعار بانخفاض الرصيد.';
$string['lowbalancenotify_desc'] = 'إذا تم تمكينه وكان رصيد المستخدم أقل من أو يساوي الشرط، فستظهر إشعارات تحذيرية في كل صفحة في الموقع.';
$string['lowerletters'] = 'أحرف صغيرة';

$string['mainbalance'] = 'الرصيد الرئيسي: ';
$string['manualrefundboxlabel'] = 'حدد هذا المربع لعرض طرق الشحن.';
$string['maxavailable'] = 'الحد الأقصى المتاح';
$string['maxenrolled'] = 'الحد الأقصى للمستخدمين المسجلين';
$string['maxenrolled_help'] = 'يحدد الحد الأقصى لعدد المستخدمين الذين يمكنهم التسجيل. 0 يعني عدم وجود حد.';
$string['maxenrolledreached'] = 'تم الوصول بالفعل إلى الحد الأقصى لعدد المستخدمين المسموح لهم بالتسجيل.';
$string['messagebody_credit'] = 'تمت إضافة مبلغ {$a->amount} إلى محفظتك
<br>
رصيدك قبل ذلك كان {$a->before}
<br>
رصيدك الآن هو: {$a->balance}
<br>
مزيد من المعلومات: {$a->desc}. في: {$a->time}';
$string['messagebody_debit'] = 'يُخصم مبلغ {$a->amount} من محفظتك
<br>
رصيدك قبل ذلك كان {$a->before}
<br>
رصيدك الآن هو: {$a->balance}
<br>
مزيد من المعلومات: {$a->desc}. في: {$a->time}';
$string['messageprovider:expiry_notification'] = 'إشعارات انتهاء صلاحية التسجيل في المحفظة';
$string['messageprovider:wallet_transaction'] = 'إشعارات معاملات المحفظة';
$string['messagesubject'] = 'معاملات المحفظة ({$a})';
$string['migrate_enrollments_task'] = 'نقل التسجيلات وأرصدة المستخدمين من enrol_credit إلى enrol_wallet';
$string['mintransfer'] = 'الحد الأدنى لمبلغ التحويل هو {$a}';
$string['mintransfer_config'] = 'الحد الأدنى المسموح به للنقل';
$string['mintransfer_config_desc'] = 'الحد الأدنى المسموح به لمبلغ التحويل، لا يمكن للمستخدمين تحويل رصيد لبعضهم البعض أقل من هذا المبلغ.';
$string['mobile_bycategory'] = 'الرصيد حسب التصنيف';
$string['mobile_copycode'] = 'نسخ الرمز';
$string['mobile_copylink'] = 'نسخ رابط التسجيل';
$string['mobile_couponadded'] = 'تمت إضافة {$a} إلى محفظتك.';
$string['mobile_couponapply'] = 'تطبيق الكوبون';
$string['mobile_couponcode'] = 'رمز الكوبون';
$string['mobile_coupondiscountonly'] = 'يمكن استخدام كوبونات الخصم فقط هنا. إذا كان هذا الكوبون يضيف مالًا فاستخدمه في صفحة المحفظة أولًا.';
$string['mobile_couponerror'] = 'تعذر استخدام الكوبون. حاول مرة أخرى.';
$string['mobile_couponisdiscount'] = 'هذا الكوبون يعطي خصمًا. اكتبه عند التسجيل في مقرر.';
$string['mobile_couponplaceholder'] = 'كوبون خصم (اختياري)';
$string['mobile_couponrepeated'] = 'أضيف هذا الكوبون إلى محفظتك قبل لحظات. لاستخدامه مرة أخرى انتظر دقيقة.';
$string['mobile_coupons'] = 'الكوبونات في التطبيق';
$string['mobile_coupons_desc'] = 'يمكن للمستخدمين استخدام الكوبونات في تطبيق Moodle: كوبونات إضافة المال في صفحة المحفظة، وكوبونات الخصم عند التسجيل (إذا كان التسجيل من التطبيق مفعلًا).';
$string['mobile_couponsdisabled'] = 'لا يمكن استخدام الكوبونات في التطبيق.';
$string['mobile_couponuse'] = 'استخدام كوبون';
$string['mobile_enrolfor'] = 'التسجيل مقابل {$a}';
$string['mobile_enrolfree'] = 'التسجيل مجانًا';
$string['mobile_enrolled'] = 'مسجل';
$string['mobile_enroltitle'] = 'التسجيل باستخدام محفظتك';
$string['mobile_error'] = 'تعذر إكمال التسجيل.';
$string['mobile_free'] = 'مجاني';
$string['mobile_heading_desc'] = 'تعرض صفحة المحفظة في تطبيق Moodle الرصيد والمعاملات دائمًا. الخيارات التالية تضيف المزيد إلى التطبيق. قبل تفعيلها تأكد أن قواعد متاجر التطبيقات تسمح بها لتطبيقك: فقد يكون بيع المحتوى الرقمي برصيد أو كوبونات تم شراؤها خارج التطبيق، أو وضع رابط لصفحة شرائها، مقيدًا. يرى المستخدمون التغيير بعد فتح التطبيق مرة أخرى أو تحديث بيانات الموقع.';
$string['mobile_mainbalance'] = 'الرصيد الرئيسي';
$string['mobile_missing'] = 'رصيدك غير كافٍ. تحتاج إلى {$a} إضافية.';
$string['mobile_newer'] = 'المعاملات الأحدث';
$string['mobile_nooffers'] = 'لا توجد عروض الآن.';
$string['mobile_notransactions'] = 'لا توجد معاملات بعد.';
$string['mobile_older'] = 'المعاملات الأقدم';
$string['mobile_price'] = 'السعر: {$a}';
$string['mobile_pricechanged'] = 'تغير السعر، لذلك لم يتم دفع أي مبلغ. يرجى المحاولة مرة أخرى.';
$string['mobile_referralfull'] = 'لقد وصلت إلى الحد الأقصى للإحالات.';
$string['mobile_referralgift'] = 'هدية بقيمة {$a} في انتظارك. التحق بمقرر للحصول عليها.';
$string['mobile_referralinfo'] = 'أرسل الرابط أو الرمز إلى صديق. عندما يسجل به ويلتحق بمقرر، يحصل كل منكما على {$a} في المحفظة.';
$string['mobile_referralmessage'] = 'انضم إلى {$a->site} واحصل على {$a->amount} في محفظتك عند الالتحاق بمقرر: {$a->url}';
$string['mobile_referralremain'] = 'عدد الدعوات المتبقية لك: {$a}';
$string['mobile_sharewhatsapp'] = 'مشاركة عبر واتساب';
$string['mobile_spend'] = 'الدفع من المحفظة في التطبيق';
$string['mobile_spend_desc'] = 'يمكن للمستخدمين الدفع من محفظتهم داخل تطبيق Moodle: للتسجيل في مقرر، ولفتح نشاط أو قسم عليه تقييد بالدفع من المحفظة.';
$string['mobile_spenddisabled'] = 'لا يمكن الدفع من المحفظة في التطبيق.';
$string['mobile_topupsite'] = 'شحن الرصيد على الموقع';
$string['mobile_transfercredit'] = 'يصل إلى المستلم: {$a}';
$string['mobile_transferdebit'] = 'يُخصم من محفظتك: {$a}';
$string['mobile_transferemail'] = 'البريد الإلكتروني للمستلم';
$string['mobile_transferempty'] = 'اكتب البريد الإلكتروني والمبلغ.';
$string['mobile_transfererror'] = 'لم يكتمل التحويل. راجع رصيدك قبل المحاولة مرة أخرى.';
$string['mobile_transferfeereceiver'] = 'توجد رسوم {$a}%، تُخصم مما يصل إلى المستلم.';
$string['mobile_transferfeesender'] = 'توجد رسوم {$a}%، تُخصم من محفظتك مع المبلغ.';
$string['mobile_transferfrom'] = 'من';
$string['mobile_transfernoanswer'] = 'لم يصل رد. ربما تم التحويل: راجع رصيدك قبل المحاولة مرة أخرى.';
$string['mobile_transferrepeated'] = 'لقد أرسلت هذا المبلغ إلى هذا المستخدم منذ لحظات. لإرساله مرة أخرى انتظر دقيقة واحدة.';
$string['mobile_transfersend'] = 'إرسال';
$string['mobile_weblink'] = 'رابط إلى الموقع';
$string['mobile_weblink_desc'] = 'يعرض تطبيق Moodle أزرارًا تفتح صفحة المحفظة على الموقع لشحن الرصيد. إذا كان التسجيل من التطبيق معطلًا، تفتح صفحة التسجيل في المقرر على الموقع أيضًا.';
$string['mobile_yourbalance'] = 'رصيدك: {$a}';
$string['mobileapp'] = 'تطبيق Moodle';
$string['moredetails'] = 'المزيد من التفاصيل';
$string['move_amount'] = 'المبلغ المراد نقله';
$string['move_back'] = 'إرجاع المبلغ إلى مكانه';
$string['move_deletedcategory'] = 'تصنيف محذوف ({$a})';
$string['move_desc'] = 'نقل من "{$a->from}" إلى "{$a->to}"{$a->type}: {$a->reason}';
$string['move_done'] = 'تم نقل {$a->amount} من "{$a->from}" إلى "{$a->to}" للمستخدم {$a->user}.';
$string['move_from'] = 'خصم من';
$string['move_gift'] = 'منها هدية';
$string['move_invalid'] = 'هذا النقل غير ممكن.';
$string['move_nonrefundable'] = 'غير قابل للاسترداد';
$string['move_nothing'] = 'لا يوجد رصيد لهذا المستخدم يمكن نقله.';
$string['move_reason'] = 'السبب';
$string['move_reason_help'] = 'يتم حفظه مع المعاملتين، ويمكن للمستخدم قراءته.';
$string['move_refundable'] = 'قابل للاسترداد';
$string['move_sameplace'] = 'اختر مكانا آخر، أو غيّر نوع المال.';
$string['move_selectuser'] = 'اختر مستخدما لعرض أرصدته ونقل المال بينها. إجمالي المحفظة لا يتغير.';
$string['move_to'] = 'إضافة إلى';
$string['move_toomuch'] = 'يمكن نقل {$a} فقط.';
$string['move_type'] = 'نوع المال';
$string['move_type_keep'] = 'إبقاؤه كما هو';
$string['move_type_nonrefundable'] = 'من قابل للاسترداد إلى غير قابل للاسترداد';
$string['move_type_refundable'] = 'من غير قابل للاسترداد إلى قابل للاسترداد';
$string['movebalance'] = 'نقل الرصيد بين التصنيفات';
$string['movebalance_help'] = 'انقل رصيد مستخدم من رصيد إلى آخر، مثلًا من رصيد تصنيف إلى الرصيد الرئيسي، أو حوّله بين قابل للاسترداد وغير قابل للاسترداد. لا يتغير إجمالي رصيد المستخدم.';
$string['mustselectchar'] = 'يجب تحديد نوع حرف واحد على الأقل.';
$string['mywallet'] = 'محفظتي';
$string['mywalletnav'] = 'عرض محفظتي في شريط التنقل.';
$string['mywalletnav_desc'] = 'عند التمكين يظهر رابط (محفظتي) المؤدي إلى صفحة المحفظة في شريط التنقل الرئيسي.';

$string['negativebalance'] = 'الرصيد لا يمكن أن يكون بالسالب. محاولة لخصم {$a->amount} من أصل رصيد {$a->before}';
$string['newenrols'] = 'السماح بالتسجيلات الجديدة';
$string['newenrols_desc'] = 'السماح للمستخدمين بالتسجيل في المقررات الجديدة بشكل افتراضي.';
$string['newenrols_help'] = 'يحدد هذا الإعداد ما إذا كان يمكن للمستخدم التسجيل في هذه المقرر أم لا.';
$string['newusergift'] = 'هدايا للمستخدمين الجدد';
$string['newusergift_desc'] = 'تطبيق هدية المحفظة للمستخدم الجديد في موقع مودل';
$string['newusergift_enable'] = 'تمكين هدايا المستخدم الجديد';
$string['newusergift_enable_help'] = 'في حالة التمكين، سيحصل المستخدمون الجدد على الهدية التي قررتها في محفظتهم.';
$string['noaccount'] = 'لا يوجد حساب';
$string['nochange'] = 'لا تغيير';
$string['nocost'] = 'تكلفة هذا المقرر الدراسي غير صالحة';
$string['nocoupons'] = 'تعطيل الكوبونات';
$string['nodiscountstoshow'] = 'لا توجد خصومات للعرض.';
$string['nonrefundable'] = 'غير قابل للاسترداد';
$string['nonrefundable_transform_desc'] = 'تحويل المعاملة إلى غير قابلة للاسترداد بسبب انتهاء فترة الاسترداد. ';
$string['nooverridescohorts'] = 'لا توجد مجموعات نموذجية لاستثنائها';
$string['noreferraldata'] = 'لم يسجل أحد بالرابط الخاص بك بعد.';
$string['not_set'] = 'غير محدد';
$string['notequal'] = 'لا يساوي';
$string['noticecondition'] = 'الحد الأدنى لرصيد الإخطار';
$string['noticecondition_desc'] = 'إذا كان الرصيد أصغر من أو يساوي هذا الشرط، فسيظهر إشعار للمستخدم.';
$string['notrefund'] = ' غير قابل للاسترداد (إضافي): ';

$string['offer_set'] = 'مجموعة عروض';
$string['offer_set_desc_all'] = '{$a} عند تحقق جميع الشروط التالية:';
$string['offer_set_desc_any'] = '{$a} عند تحقق أي من الشروط التالية:';
$string['offer_subset_desc_all'] = 'جميع الشروط التالية:';
$string['offer_subset_desc_any'] = 'أي من الشروط التالية:';
$string['offer_type_not_available'] = 'نوع العرض المحدد {$a} غير متاح.';
$string['offers'] = 'عروض';
$string['offers_ce_desc'] = '{$a->discount} إن كنت بالفعل مشترك في  {$a->condition} من هذه المقررات:<br> {$a->courses}';
$string['offers_course_enrol_based'] = 'خصم مبني على الإشتراك في مقررات أخرى';
$string['offers_desc'] = 'العروض والمقررات المجانية';
$string['offers_discountpercent'] = '<strong>خصم {$a}%</strong>';
$string['offers_error_ce'] = 'يرجى تحديد مقرر واحد على الأقل.';
$string['offers_error_discountvalue'] = 'قيمة الخصم غير صالحة.';
$string['offers_error_ncnumber'] = 'يرجى اختيار عدد المقررات.';
$string['offers_error_otherccoursesexceed'] = 'هذا العدد يتجاوز العدد الفعلي للمقررات في هذا التصنيف.';
$string['offers_error_othercnocourses'] = 'يرجى تحديد عدد المقررات.';
$string['offers_error_othercnotexist'] = 'التصنيف غير موجود.';
$string['offers_error_pfnovalue'] = 'يرجى إدخال قيمة.';
$string['offers_error_pfselect'] = 'يرجى تحديد حقل من حقول الملف الشخصي.';
$string['offers_error_timefrom'] = 'لا يمكن أن يكون هذا الوقت بعد وقت الانتهاء.';
$string['offers_error_timeto'] = 'لا يمكن تحديد وقت في الماضي.';
$string['offers_location_based'] = 'عرض مبني على الموقع الجغرافي';
$string['offers_nc_desc'] = '{$a->discount} إن كنت بالفعل مشترك في عدد {$a->number} مقررات لنفس الفئة {$a->catname}';
$string['offers_number_courses_base'] = 'عرض مبني على عدد المقررات';
$string['offers_other_category_courses_based'] = 'عدد المقررات في تصنيف آخر';
$string['offers_pf_desc'] = '{$a->discount} إن كانت خانة الملف الشخصي {$a->field} {$a->op} "{$a->value}"';
$string['offers_pfop_contains'] = 'يحتوي على';
$string['offers_pfop_doesnotcontain'] = 'لا يحتوي على';
$string['offers_pfop_endswith'] = 'يتنهي بـ';
$string['offers_pfop_isempty'] = 'فارغ';
$string['offers_pfop_isequalto'] = 'يساوي';
$string['offers_pfop_isnotempty'] = 'غير فارغ';
$string['offers_pfop_startswith'] = 'يبدأ بـ';
$string['offers_please_select'] = 'يرجى اختيار نوع العرض المراد إضافته';
$string['offers_profile_field'] = 'حقل الملف الشخصي';
$string['offers_profile_field_based'] = 'عرض مبني على حقل في الملف الشخصي';
$string['offers_time_based'] = 'خصم خلال فترة زمنية محددة';
$string['offers_time_desc'] = '{$a->discount} إن إشتركت في الكورس في الفترة من {$a->from} إلى {$a->to}';
$string['offers_upto'] = 'خصم حتى {$a}%';
$string['offersnav'] = 'إضافة العروض إلى شريط التنقل الرئيسي';
$string['offersnav_desc'] = 'أو يمكنك الضغط هنا لإضافة العروض إلى شريط التنقل الرئيسي.';
$string['othercourserestriction'] = 'لا يمكنك تسجيل نفسك في هذا المقرر إلا إذا كنت مسجلًا في {$a->number} على الأقل من هذه المقررات {$a->courses}';

$string['paymentaccount'] = 'حساب الدفع';
$string['paymentaccount_help'] = 'اختر حساب الدفع الذي ستقبل فيه الدفعات';
$string['paymentrequired'] = 'يمكنك الدفع لهذه المقرر مباشرة باستخدام طرق الدفع المتاحة';
$string['paymenttopup_desc'] = 'الدفع لتعبئة المحفظة';
$string['percent_error'] = 'يجب أن تكون النسبة المئوية من 0 إلى 99.99';
$string['percentcoupondisabled'] = 'كوبونات الخصم غير مفعلة في هذا الموقع.';
$string['percentdiscountcoupon'] = 'كوبون الخصم المئوية';
$string['pluginconfig'] = 'إعدادات المحفظة';
$string['pluginconfig_help'] = 'كل إعدادات الإضافة: العملة والاسترداد والتحويل والإحالات والكوبونات والاسترداد النقدي وتطبيق مودل.';
$string['pluginname'] = 'التسجيل عن طريق المحفظة';
$string['pluginname_desc'] = '';
$string['privacy:metadata'] = 'لا يقوم البرنامج الإضافي للتسجيل في المحفظة بتخزين أي بيانات شخصية.';
$string['privacy:metadata:enrol_wallet_awards'] = 'يحتفظ بمعلومات عن الجوائز التي يحصل عليها المستخدم.';
$string['privacy:metadata:enrol_wallet_awards:amount'] = 'قيمة الجائزة.';
$string['privacy:metadata:enrol_wallet_awards:courseid'] = 'معرف المقرر المكتمل.';
$string['privacy:metadata:enrol_wallet_awards:grade'] = 'الدرجة الكلية التي حصل عليها المستخدم في المقرر.';
$string['privacy:metadata:enrol_wallet_awards:userid'] = 'معرف المستخدم.';
$string['privacy:metadata:enrol_wallet_balance'] = 'يحتفظ بتفاصيل رصيد المستخدم.';
$string['privacy:metadata:enrol_wallet_balance:catbalance'] = 'كل المعلومات عن أرصدة التصنيفات.';
$string['privacy:metadata:enrol_wallet_balance:freegift'] = 'مقدار ما تم الحصول عليه من رصيد الموقع كهدايا.';
$string['privacy:metadata:enrol_wallet_balance:nonrefundable'] = 'المبلغ غير القابل للاسترداد في رصيد الموقع.';
$string['privacy:metadata:enrol_wallet_balance:refundable'] = 'المبلغ القابل للاسترداد في رصيد الموقع.';
$string['privacy:metadata:enrol_wallet_balance:userid'] = 'معرف المستخدم.';
$string['privacy:metadata:enrol_wallet_cond_discount'] = 'قواعد الخصم المشروط، ولا تحتوي على أي معلومات شخصية.';
$string['privacy:metadata:enrol_wallet_cond_discount:usermodified'] = 'معرف المستخدم الذي عدّل قاعدة الخصم.';
$string['privacy:metadata:enrol_wallet_coupons_usage'] = 'يحتفظ بمعلومات عن الكوبونات التي استخدمها كل مستخدم.';
$string['privacy:metadata:enrol_wallet_coupons_usage:instanceid'] = 'معرف طريقة التسجيل التي استُخدم فيها الكوبون.';
$string['privacy:metadata:enrol_wallet_coupons_usage:userid'] = 'معرف المستخدم.';
$string['privacy:metadata:enrol_wallet_hold_gift'] = 'يخزن معلومات عن هدايا الإحالة قيد الحجز.';
$string['privacy:metadata:enrol_wallet_hold_gift:amount'] = 'قيمة هدية الإحالة.';
$string['privacy:metadata:enrol_wallet_hold_gift:courseid'] = 'معرف المقرر الذي سجل فيه المستخدم المُحال وحصل بسببه على الهدية.';
$string['privacy:metadata:enrol_wallet_hold_gift:referred'] = 'اسم المستخدم الخاص بالمستخدم المُحال.';
$string['privacy:metadata:enrol_wallet_hold_gift:referrer'] = 'معرف المستخدم صاحب الإحالة.';
$string['privacy:metadata:enrol_wallet_items'] = 'يخزن بعض المعلومات غير الحساسة قبل كل عملية دفع، وتشمل المبلغ والعملة وما يدفع المستخدم مقابله.';
$string['privacy:metadata:enrol_wallet_items:cost'] = 'تكلفة البند، سواء كان بند شحن افتراضيًا أو طريقة تسجيل.';
$string['privacy:metadata:enrol_wallet_items:currency'] = 'عملة البند.';
$string['privacy:metadata:enrol_wallet_items:instanceid'] = 'معرف طريقة التسجيل إن وجد.';
$string['privacy:metadata:enrol_wallet_items:userid'] = 'معرف المستخدم.';
$string['privacy:metadata:enrol_wallet_referral'] = 'يحتفظ بمعلومات عن برنامج الإحالة.';
$string['privacy:metadata:enrol_wallet_referral:code'] = 'رمز إحالة فريد.';
$string['privacy:metadata:enrol_wallet_referral:userid'] = 'معرف المستخدم.';
$string['privacy:metadata:enrol_wallet_referral:users'] = 'أسماء المستخدمين الذين تمت إحالتهم بواسطة هذا المستخدم.';
$string['privacy:metadata:enrol_wallet_referral:usetimes'] = 'عدد مرات استخدام رمز الإحالة.';
$string['privacy:metadata:enrol_wallet_transactions'] = 'يحتفظ بمعلومات عن كل معاملة في المحفظة.';
$string['privacy:metadata:enrol_wallet_transactions:amount'] = 'مبلغ المعاملة.';
$string['privacy:metadata:enrol_wallet_transactions:balance'] = 'الرصيد بعد المعاملة.';
$string['privacy:metadata:enrol_wallet_transactions:balbefore'] = 'الرصيد قبل المعاملة.';
$string['privacy:metadata:enrol_wallet_transactions:description'] = 'وصف المعاملة، ويحتوي على تفاصيل عن المقرر أو الطريقة التي شحن بها المستخدم محفظته.';
$string['privacy:metadata:enrol_wallet_transactions:norefund'] = 'ما إذا كان مبلغ هذه المعاملة قابلًا للاسترداد أم لا.';
$string['privacy:metadata:enrol_wallet_transactions:type'] = 'نوع المعاملة (خصم أو شحن).';
$string['privacy:metadata:enrol_wallet_transactions:userid'] = 'معرف المستخدم.';
$string['privacy:metadata:enrol_wallet_tx_parts'] = 'أنواع الأموال التي أخذتها عملية دفع من المحفظة، وأعادها الاسترداد.';
$string['privacy:metadata:enrol_wallet_tx_parts:free'] = 'الهدية المجانية.';
$string['privacy:metadata:enrol_wallet_tx_parts:nonrefundable'] = 'الأموال غير القابلة للاسترداد.';
$string['privacy:metadata:enrol_wallet_tx_parts:refundable'] = 'الأموال القابلة للاسترداد.';
$string['privacy:metadata:enrol_wallet_tx_parts:userid'] = 'المستخدم.';
$string['privacy:metadata:preference:couponfails'] = 'عدد أكواد الكوبونات غير الموجودة ووقت أولها، ويُستخدم لإبطاء تخمين أكواد الكوبونات.';
$string['privacy:metadata:wordpress'] = 'يحتفظ بمعلومات مهمة عن المستخدم تُرسل إلى موقع ووردبريس المرتبط لإنشاء حساب للمستخدم هناك تلقائيًا.';
$string['privacy:metadata:wordpress:email'] = 'عنوان البريد الإلكتروني.';
$string['privacy:metadata:wordpress:password'] = 'كلمة المرور كما هي دون تشفير بعد إنشاء المستخدم، أو نص عشوائي إذا كان المستخدم موجودًا بالفعل.';
$string['privacy:metadata:wordpress:userid'] = 'معرف المستخدم.';
$string['privacy:metadata:wordpress:username'] = 'اسم المستخدم.';
$string['profile_field_map'] = 'تعيين حقل الملف الشخصي';
$string['profile_field_map_help'] = 'اختر حقل الملف الشخصي الذي يقوم بتخزين المعلومات حول الخصومات في ملفات تعريف المستخدمين.';
$string['purchase'] = 'شراء';
$string['purchase_discounts'] = 'خصم الشراء';
$string['purchasedescription'] = 'التسجيل في المقرر {$a}';

$string['randomcoupons'] = 'كوبونات عشوائية';
$string['receiver'] = 'المستقبل';
$string['reconciliation_difference'] = 'الفرق';
$string['reconciliation_ledger'] = 'حسب المعاملات';
$string['reconciliation_moodleonly'] = 'فحص الأرصدة يعمل فقط عندما تكون الأرصدة محفوظة في مودل.';
$string['reconciliation_none'] = 'كل الأرصدة مطابقة للمعاملات.';
$string['reconciliation_report'] = 'فحص الأرصدة';
$string['reconciliation_report_help'] = 'يجب أن يساوي رصيد المستخدم مجموع ما أُضيف مطروحًا منه ما خُصم. تعرض هذه الصفحة المستخدمين الذين يختلف رصيدهم عن ذلك، وسببه غالبًا إصدار قديم من الإضافة أو تعديل يدوي في قاعدة البيانات. لا يتغير أي شيء هنا: افتح معاملات المستخدم لمعرفة السبب، ثم صحّح الرصيد بإضافة أو خصم عند الحاجة.';
$string['reconciliation_stored'] = 'الرصيد المحفوظ';
$string['referral'] = 'الإحالة';
$string['referral_amount'] = 'مبلغ الإحالة.';
$string['referral_amount_desc'] = 'مبلغ الهدية الذي سيحصل عليه كل من المستخدمين المُحالين والمحالين في محفظتهم.';
$string['referral_banner'] = 'ادعُ صديقًا ويحصل كل منكما على';
$string['referral_code'] = 'رمز الإحالة';
$string['referral_code_signup'] = '';
$string['referral_code_signup_help'] = 'إذا كان هذا فارغاً، أدخل رمز الإحالة لتلقي هدية الإحالة.';
$string['referral_codenote'] = 'إذا سجل صديقك بدون الرابط، يمكنه إدخال هذا الرمز في نموذج التسجيل.';
$string['referral_copiedcode'] = 'تم نسخ الرمز.';
$string['referral_copiedurl'] = 'تم نسخ الرابط.';
$string['referral_copycode'] = 'نسخ الرمز';
$string['referral_copyurl'] = 'نسخ الرابط';
$string['referral_done'] = 'تم استلام الهدية';
$string['referral_enabled'] = 'تمكين برنامج الإحالة';
$string['referral_exceeded'] = 'رمز الإحالة: {$a} يتجاوز الحد الأقصى للاستخدام .';
$string['referral_gift'] = 'بسبب رمز الإحالة من المستخدم: {$a}';
$string['referral_hold'] = 'في انتظار أول التحاق بمقرر';
$string['referral_holdgift'] = 'هدية بقيمة {$a->amount} في انتظارك بدعوة من {$a->name}. التحق بمقرر للحصول عليها.';
$string['referral_how'] = 'كيف يعمل البرنامج';
$string['referral_invite'] = 'ادعُ أصدقاءك';
$string['referral_invited'] = 'أصدقاء سجلوا في الموقع';
$string['referral_max'] = 'الحد الأقصى للإحالات';
$string['referral_max_desc'] = 'الحد الأقصى للمرات التي يمكن للمستخدم أن يتلقى فيها هدايا الإحالة (0 يعني غير محدود).';
$string['referral_nogift'] = 'لا توجد هدية لدعوة الأصدقاء حاليًا.';
$string['referral_noparents'] = 'غير مسموح لأولياء الأمور بالدخول إلى برنامج الإحالة.';
$string['referral_not_enabled'] = 'برنامج الإحالة غير مفعل.';
$string['referral_notexist'] = 'الكود: \' {$a} \' غير موجود في قاعدة البيانات.';
$string['referral_past'] = 'أصدقاؤك المدعوون';
$string['referral_plugins'] = 'تسجيل المكونات الإضافية';
$string['referral_plugins_desc'] = 'بما أن المستخدمين لا يحصلون على هدية الإحالة حتى يتم تسجيل المستخدم المُحال في مقرر تدريبية للتأكد من أنه مستخدم نشط.<br/>اختر طرق التسجيل المسموح بها لجعل المستخدمين يتلقون هذه الهدية ';
$string['referral_problem_amount'] = 'قيمة الهدية 0، لذلك لا يحصل أحد على هدية. حددها في إعدادات المحفظة.';
$string['referral_problem_signup'] = 'لا يمكن للمستخدمين إنشاء حساب في هذا الموقع، لذلك لا يعمل الرابط. فعّل التسجيل الذاتي.';
$string['referral_program'] = 'برنامج الإحالات';
$string['referral_program_desc'] = 'يمكن للمستخدمين الحاليين إحالة مستخدم جديد للانضمام إلى هذا الموقع وسيحصل كلاهما على هدية إحالة.';
$string['referral_received'] = 'الهدايا المستلمة';
$string['referral_receivedon'] = 'استُلمت في {$a}';
$string['referral_remain'] = 'الدعوات المتبقية';
$string['referral_share'] = 'مشاركة';
$string['referral_share_body'] = 'لقد دعوتك للإنضمام لموقع {$a->site} إستخدم الرابط {$a->url} لتسجيل الدخول وسوف تحصل على {$a->amount} هدية على محفظتك!';
$string['referral_share_subject'] = 'انضم إلى {$a->site} واحصل على رصيد مجاني في محفظتك.';
$string['referral_shareon'] = 'شاركه عبر';
$string['referral_signedup'] = 'سجل في {$a}';
$string['referral_site_desc'] = 'تضاف الهدية عندما يسجل صديقك بالرابط الخاص بك ويلتحق بمقرر.';
$string['referral_step_gift'] = 'يلتحق بمقرر، ويحصل كل منكما على {$a} في المحفظة.';
$string['referral_step_send'] = 'أرسل الرابط إلى صديق.';
$string['referral_step_signup'] = 'ينشئ صديقك حسابًا بالرابط أو بالرمز.';
$string['referral_title'] = 'ادعُ أصدقاءك ويحصل كل منكم على';
$string['referral_topup'] = 'بسبب إحالة المستخدم: {$a}.';
$string['referral_url'] = 'رابط الدعوة الخاص بك';
$string['referral_user'] = 'الإحالات';
$string['referral_waiting'] = 'هدايا في الانتظار';
$string['refund'] = 'استرداد';
$string['refundable'] = 'قابل للاسترداد';
$string['refundperiod'] = 'فترة السماح لاسترداد الأموال';
$string['refundperiod_desc'] = 'الوقت الذي لا يستطيع المستخدمون بعده استرداد ما دفعوه لتعبئة محفظتهم. 0 يعني استرداد الأموال في أي وقت.';
$string['refundpolicy'] = 'سياسة الاسترداد اليدوية';
$string['refundpolicy_default'] = '<h5>سياسة استرداد الأموال</h5>
يرجى ملاحظة ما يلي:<br>
لا يمكن استرداد المبلغ المدفوع لتعبئة محفظتك في الحالات التالية:<br>
1- إذا كان هذا المبلغ بسبب هدية أو مكافأة أو استرداد نقدي للمستخدم الجديد.<br>
2- إذا انتهت فترة سماح الاسترداد (14 يومًا).<br>
3- أي مبلغ تم استخدامه بالفعل في التسجيل غير قابل للاسترداد.<br>
عند شحن محفظتك بأي طريقة يعني موافقتك على هذه السياسة.';
$string['refundpolicy_help'] = 'حدد سياسة استرداد مخصصة للمستخدمين ليكونوا على دراية بحالة كيفية استرداد أموالهم أو عدم استردادها قبل تعبئة محفظتهم. سيتم عرض هذه السياسة للمستخدمين بأي شكل من الأشكال لإعادة شحن محفظتهم، أو عرض رصيدهم. ';
$string['refunduponunenrol_desc'] = 'تم استرداد المبلغ بمبلغ {$a->credit} بعد خصم رسوم إلغاء التسجيل البالغة {$a->fee} في المقرر: {$a->coursename}.';
$string['repurchase'] = 'إعادة شراء';
$string['repurchase_desc'] = 'إعدادات لإعادة شراء المقررات. إن تم تفعيلها يمكن للمستخدمين إعادة شراء المقررات بعد إنتهاء وقت الدخول.';
$string['repurchase_firstdis'] = 'تخفيض إعادة الشراء لأول مرة';
$string['repurchase_firstdis_desc'] = 'إذا تم تحديدها يحصل المستخدم على خصم بهذه النسبة (0 - 100) عند شراء المقرر للمرة الثانية.';
$string['repurchase_seconddis'] = 'تخفيض إعادة الشراء لثاني مرة';
$string['repurchase_seconddis_desc'] = 'تطبيق تخفيض للمستخدم لإعادة الشراء لثاني مرة مما يعني انها ثالث مرة للمستخدم شراء المقرر ويجب أن تكون من 0 إلى 100 وأن تكون أزيد من تخفيض أول مرة';
$string['reset'] = 'تصفير';
$string['restriction'] = 'القيود';
$string['restrictionenabled'] = 'تمكين القيود.';
$string['restrictionenabled_desc'] = 'عند التعطيل، لن يتم التحقق من أي قيود.';
$string['restrictions'] = 'قيود التسجيل';
$string['restrictions_desc'] = 'كما في أقسام المقرر وأنشطته، يتيح التسجيل بالمحفظة الآن إضافة قيود على التسجيل. لم يتم اختبار كل إضافات تقييد الوصول جيدًا، لذلك يمكنك أن تختار من هنا ما يعمل بشكل سليم، ويرجى الإبلاغ عن أي خطأ حتى نتمكن من تحسين هذه الخاصية.';
$string['role'] = 'الدور المعين الافتراضي';

$string['selectuser'] = 'برجاء إختيار مستخدم.';
$string['sendcoursewelcomemessage'] = 'أرسل رسالة ترحيب للمقرر';
$string['sendcoursewelcomemessage_help'] = 'عندما يقوم المستخدم بالتسجيل في المقرر، قد يتم إرسال رسالة ترحيب عبر البريد الإلكتروني إليه. إذا تم إرساله من جهة اتصال المقرر الدراسي (المدرس بشكل افتراضي)، وكان لدى أكثر من مستخدم هذا الدور، فسيتم إرسال البريد الإلكتروني من المستخدم الأول الذي تم تعيينه للدور.';
$string['sender'] = 'المرسل';
$string['sendexpirynotificationstask'] = 'مهمة التسجيل في المحفظة ترسل إشعارات انتهاء الصلاحية';
$string['sendpaymentbutton'] = 'الدفع المباشر';
$string['showbalance'] = 'مشاهدة الرصيد';
$string['showprice'] = 'أظهر السعر على أيقونة التسجيل';
$string['showprice_desc'] = 'في حالة التحديد، سيتم عرض سعر المقرر فوق أيقونة التسجيل في بطاقة المقرر.';
$string['singlecoupon'] = 'كوبون واحدة';
$string['smallerthan'] = 'أصغر من';
$string['smallerthanorequal'] = 'أصغر من أو يساوي';
$string['source'] = 'المصدر';
$string['source_authextrafee'] = 'رسوم تسجيل إضافية';
$string['source_authfee'] = 'رسوم التسجيل في الموقع';
$string['source_award'] = 'مكافأة إكمال مقرر';
$string['source_cashback'] = 'استرداد نقدي';
$string['source_cm'] = 'الدخول إلى نشاط';
$string['source_conditionaldiscount'] = 'خصم مشروط';
$string['source_coupon'] = 'كوبون';
$string['source_enrol'] = 'تسجيل في مقرر (برقم المقرر)';
$string['source_enrol_instance'] = 'تسجيل في مقرر';
$string['source_move'] = 'نقل بين الأرصدة';
$string['source_newaccountgift'] = 'هدية حساب جديد';
$string['source_other'] = 'أخرى';
$string['source_payment'] = 'دفع';
$string['source_referral'] = 'هدية الإحالة';
$string['source_rollback'] = 'إعادة المبلغ بعد خطأ';
$string['source_section'] = 'الدخول إلى قسم من مقرر';
$string['source_transfer'] = 'تحويل من مستخدم آخر';
$string['source_undo'] = 'تراجع عن معاملة يدوية';
$string['source_unenrol'] = 'استرداد بعد إلغاء التسجيل';
$string['source_user'] = 'بواسطة مستخدم أو مدير';
$string['source_vc'] = 'إضافة VC';
$string['sourcemoodle'] = 'محفظة موودل الداخلية';
$string['sourcewordpress'] = 'محفظة تيرا خارجية (WooWallet)';
$string['status'] = 'السماح بالتسجيلات الموجودة';
$string['status_desc'] = 'تمكين طريقة التسجيل في المحفظة في المقررات الدراسية الجديدة.';
$string['status_help'] = 'إذا تم تمكينه مع تعطيل \' السماح بالتسجيلات الجديدة \' ، فلن يتمكن سوى المستخدمين الذين قاموا بالتسجيل مسبقًا من الوصول إلى المقرر. إذا تم تعطيلها، فسيتم تعطيل طريقة التسجيل هذه بشكل فعال، حيث يتم تعليق جميع التسجيلات الحالية ولا يمكن للمستخدمين الجدد التسجيل.';
$string['submit_coupongenerator'] = 'إنشاء';
$string['suboffer'] = 'عرض فرعي كشرط';
$string['summary_added'] = 'المضاف';
$string['summary_closing'] = 'رصيد آخر المدة';
$string['summary_couponadded'] = 'المضاف إلى المحافظ';
$string['summary_couponcodes'] = 'عدد الكوبونات المختلفة';
$string['summary_debt'] = 'الديون';
$string['summary_deletedcourse'] = 'مقرر أو طريقة تسجيل محذوفة';
$string['summary_download'] = 'تنزيل هذا الجدول';
$string['summary_invalidrange'] = 'تاريخ النهاية قبل تاريخ البداية.';
$string['summary_month'] = 'الشهر';
$string['summary_net'] = 'الصافي';
$string['summary_number'] = 'المعاملات';
$string['summary_opening'] = 'رصيد أول المدة';
$string['summary_paid'] = 'المدفوع';
$string['summary_payments'] = 'عدد المدفوعات';
$string['summary_refunded'] = 'المسترد';
$string['summary_refunds'] = 'عدد مرات الاسترداد';
$string['summary_report'] = 'ملخص المحفظة';
$string['summary_report_help'] = 'إجماليات فترة محددة: حسب الشهر والمصدر والمقرر ونوع الكوبون، وما على الموقع للمستخدمين الآن.';
$string['summary_tab_coupons'] = 'الكوبونات';
$string['summary_tab_coupons_help'] = 'الكوبونات المستخدمة في هذه المدة. قيمة الخصم لا تُحفظ مع الكوبون، لذلك يظهر المبلغ فقط للكوبونات التي تضيف مالًا إلى المحفظة.';
$string['summary_tab_courses'] = 'التسجيل في المقررات والمبالغ المستردة';
$string['summary_tab_courses_help'] = 'يُحسب الاسترداد في المدة التي تم فيها، حتى لو كان الدفع قبلها. المدفوعات التي حفظتها الإصدارات القديمة من الإضافة بدون المقرر لا تظهر هنا، بل في المصدر «أخرى».';
$string['summary_tab_months'] = 'حسب الشهر';
$string['summary_tab_months_help'] = 'رصيد كل المحافظ في بداية كل شهر ونهايته، وما أُضيف وما خُصم خلاله.';
$string['summary_tab_owed'] = 'ما على الموقع الآن';
$string['summary_tab_owed_help'] = 'المبالغ الموجودة في المحافظ الآن حسب التصنيف، ولا تؤثر فيها التواريخ أعلاه. الدين هو ما يدين به المستخدمون ذوو الرصيد السالب للموقع.';
$string['summary_tab_sources'] = 'حسب المصدر';
$string['summary_tab_sources_help'] = 'من أين جاءت المبالغ وفيما استُخدمت، مثل الدفع الإلكتروني والكوبونات والتسجيلات والمبالغ المستردة.';
$string['summary_taken'] = 'المخصوم';
$string['summary_toolong'] = 'اختر {$a} شهرًا أو أقل.';
$string['summary_uses'] = 'مرات الاستخدام';
$string['syncenrolmentstask'] = 'مهمة مزامنة التسجيل في المحفظة';

$string['tellercontactinfo'] = 'بيانات التواصل مع أمين الخزنة \'{$a}\'';
$string['tellercontactinfo_desc'] = 'بيانات التواصل مع أمين الخزنة مثل رقم الهاتف أو غيره، وستظهر هذه البيانات للمستخدمين.';
$string['tellermen'] = 'من سيتم عرضهم كأمناء خزنة';
$string['tellermen_desc'] = 'المستخدمون المحددون هنا سيظهرون للجميع ضمن خيارات الشحن ليعرف المستخدمون من يمكنهم التوجه إليه لشحن محافظهم. (عدم تحديد أحد يعني عدم عرض أي شيء)';
$string['tellermen_display_guide'] = 'تحتاج المساعدة في شحن محفظتك؟ يمكنك التواصل مع أحد الأشخاص المسؤولين عن شحن المحافظ لشحنها يدويا من جهنه أو لمساعدتك لإكمال الخطوات.';
$string['tellermen_heading'] = 'أمناء الخزنة';
$string['tellermen_heading_desc'] = 'من بين جميع المستخدمين الذين لديهم صلاحية الشحن أو الخصم من محافظ المستخدمين، يحدد هذا من سيظهر في نموذج الشحن ليعرف المستخدمون من يطلبون منه شحن محافظهم.';
$string['topup'] = 'اشحن رصيدك';
$string['topup_options'] = 'خيارات الشحن';
$string['topupafterdiscount'] = 'الدفع الفعلي';
$string['topupafterdiscount_help'] = 'المبلغ بعد الخصم.';
$string['topupbycoupon'] = 'بإستخدام الكوبونات (الأكواد)';
$string['topupbypayment'] = 'دفع مباشر';
$string['topupbytellerman'] = 'يدويا عن طريقنا';
$string['topupbyvc'] = 'عن طريق التحويل لمحافظ الموبايلات أو إنسناباي';
$string['topupcoupon_desc'] = 'بواسطة رمز الكوبون {$a}';
$string['topupoffers'] = 'عروض شحن المحفظة';
$string['topupoffers_desc'] = 'عند شحن محفظتك بإحدى القيم التالية أو أكثر تحصل على خصم بالنسبة المحددة وتدفع أقل من قيمة الشحن.';
$string['topuppayment_desc'] = 'تعبئة المحفظة عن طريق دفع {$a} باستخدام بوابة الدفع.';
$string['topupvalue'] = 'قيمة الشحن';
$string['topupvalue_help'] = 'قيمة تعبئة محفظتك باستخدام طرق الدفع';
$string['total'] = 'الإجمالي';
$string['totalbalance'] = 'إجمالي الرصيد';
$string['totalfree'] = 'إجمالي الهدايا المجانية';
$string['totalnonrefundable'] = 'إجمالي غير القابل للاسترداد';
$string['totalrefundable'] = 'إجمالي القابل للاسترداد';
$string['transaction_perpage'] = 'المعاملات لكل صفحة';
$string['transaction_type'] = 'نوع المعاملة';
$string['transactionreason'] = 'السبب';
$string['transactions'] = 'معاملات المحفظة';
$string['transactions_details'] = 'مزيد من تفاصيل المعاملات';
$string['transactions_help'] = 'كل مبلغ أُضيف إلى محفظة أو خُصم منها، مع السبب والرصيد بعده.';
$string['transfer'] = 'تحويل الرصيد إلى مستخدم آخر';
$string['transfer_desc'] = 'تمكين أو تعطيل قدرة المستخدمين على تحويل الرصيد إلى مستخدمين آخرين وتحديد رسوم التحويل لكل عملية.';
$string['transfer_enabled'] = 'النقل إلى مستخدم آخر';
$string['transfer_enabled_desc'] = 'تمكين أو تعطيل قدرة المستخدمين على تحويل الرصيد إلى مستخدمين آخرين عبر البريد الإلكتروني.';
$string['transfer_notenabled'] = 'النقل من مستخدم إلى مستخدم \' غير ممكن في هذا الموقع.';
$string['transfer_toself'] = 'لا يمكنك تحويل الرصيد إلى نفسك.';
$string['transferfee_desc'] = 'لاحظ أنه سيتم خصم {$a->fee}% من {$a->from}.';
$string['transferfee_from'] = 'خصم الرسوم من:';
$string['transferfee_from_desc'] = 'اختر كيفية خصم الرسوم.<br>
من المرسل: يعني تحويل المبلغ بالكامل وخصم رصيد إضافي من المرسل.<br>
من المرسل إليه: يعني أن المبلغ المحول للمستلم أقل من المبلغ المرسل بالرسوم.';
$string['transferin_desc'] = 'استلام {$a->amount} من {$a->user}';
$string['transferout_desc'] = 'إرسال {$a->amount} إلى {$a->user}';
$string['transferout_fee_desc'] = 'إرسال {$a->amount} إلى {$a->user}، مع رسوم تحويل {$a->fee}';
$string['transferpage'] = 'تحويل الرصيد';
$string['transferpercent'] = 'رسوم التحويل %';
$string['transferpercent_desc'] = 'لتحويل مبلغ ما إلى مستخدم آخر، سيتم خصم نسبة مئوية من المرسل افتراضيًا. اضبطه على 0 حتى لا يتم خصم أي رسوم.';
$string['transformation_credit_desc'] = 'هل تستخدم enrol_credit؟ يمكنك إن أردت تحويل أرصدة جميع المستخدمين إلى محافظهم، ونقل كل التسجيلات وطرق التسجيل إلى enrol_wallet بدلًا منه. يوجد {$a->credit} من طرق التسجيل بالرصيد و{$a->enrol} من التسجيلات المطلوب نقلها.';
$string['transformation_credit_done'] = 'تمت إضافة مهمة التحويل والنقل إلى قائمة الانتظار بنجاح وستعمل قريبًا، يرجى مراجعة الأرصدة والتسجيلات بعد قليل.';
$string['transformation_credit_title'] = 'تحويل الأرصدة إلى المحفظة';
$string['turn_not_refundable_task'] = 'تحويل الرصيد إلى غير قابل للاسترداد.';

$string['undo'] = 'تراجع';
$string['undo_already'] = 'تم التراجع عن هذه المعاملة من قبل.';
$string['undo_already_short'] = 'تم التراجع';
$string['undo_credit'] = 'سيتم خصم {$a} من هذا الرصيد. إذا كان المستخدم قد أنفقه بالفعل فلن يتغير شيء.';
$string['undo_debit'] = 'سيعاد {$a} إلى نفس الأرصدة التي خصم منها.';
$string['undo_desc'] = 'تراجع {$a->user} عن المعاملة {$a->id}: {$a->reason}';
$string['undo_done'] = 'تم التراجع عن المعاملة {$a}.';
$string['undo_last'] = 'آخر 20 معاملة يدوية';
$string['undo_none'] = 'لا توجد معاملات يدوية لهذا المستخدم.';
$string['undo_noparts'] = 'لم تحفظ هذه المعاملة الأرصدة التي خصم منها المال، مثل التصفير أو الخصم القديم، لذلك لا يمكن التراجع عنها. أضف المبلغ يدويا بدلا من ذلك.';
$string['undo_noparts_short'] = 'غير ممكن';
$string['undo_notmanual'] = 'يمكن التراجع فقط عن الشحن أو الخصم اليدوي.';
$string['undo_notmanual_short'] = 'غير ممكن';
$string['undo_number'] = 'رقم المعاملة';
$string['unenrol'] = 'إلغاء تسجيل المستخدم';
$string['unenrollimitafter'] = 'لا يمكن إلغاء التسجيل الذاتي بعد:';
$string['unenrollimitafter_desc'] = 'لا يمكن للمستخدمين تسجيل أنفسهم بعد هذه الفترة من تاريخ بدء التسجيل. 0 يعني غير محدود.';
$string['unenrollimitbefor'] = 'لا يمكن إلغاء التسجيل الذاتي قبل:';
$string['unenrollimitbefor_desc'] = 'لا يمكن للمستخدمين إلغاء التسجيل بأنفسهم قبل هذه الفترة من تاريخ انتهاء التسجيل. 0 يعني عدم وجود حد.';
$string['unenrolrefund'] = 'استرداد المبلغ عند إلغاء التسجيل؟';
$string['unenrolrefund_desc'] = 'في حالة التمكين، سيتم استرداد أموال المستخدمين إذا قاموا بإلغاء تسجيلهم في المقرر.';
$string['unenrolrefund_head'] = 'استرداد أموال المستخدمين عند إلغاء التسجيل.';
$string['unenrolrefund_head_desc'] = 'أعد الرسوم المدفوعة للمقرر بعد إلغاء التسجيل فيها.';
$string['unenrolrefundfee'] = 'رسوم النسبة المئوية للاسترداد';
$string['unenrolrefundfee_desc'] = 'اختر النسبة المئوية للمبلغ الذي لن يتم استرداده بعد إلغاء التسجيل كرسوم.';
$string['unenrolrefundperiod'] = 'استرداد الأموال عند فترة سماح إلغاء التسجيل';
$string['unenrolrefundperiod_desc'] = 'إذا قام المستخدم بإلغاء تسجيله خلال هذه الفترة من تاريخ بدء التسجيل، فسيتم استرداد أمواله.';
$string['unenrolrefundpolicy'] = 'سياسة استرداد الإلغاء';
$string['unenrolrefundpolicy_default'] = '<p dir="ltr" style="text-align: left;"><strong>شروط استرداد الأموال عند إلغاء التسجيل:</strong></p>
<p dir="ltr" style="text-align: left;">
إذا قمت بإلغاء تسجيلك في المقرر خلال {period} يوم من تاريخ البدء، فسيتم رد المبلغ الذي دفعته إليك بعد خصم {fee}% من المبلغ المدفوع.
سيعود هذا المبلغ إلى محفظتك ويمكنك استخدامه للتسجيل في مقررات أخرى ولكن لا يمكن استرداده يدويًا.<br>
بالضغط على الشراء يعني أنك وافقت على هذه الشروط.
</p>';
$string['unenrolrefundpolicy_help'] = 'في حالة تمكين استرداد الأموال عند إلغاء التسجيل، ستكون هذه السياسة مرئية للمستخدمين قبل تسجيل أنفسهم في المقررات باستخدام تسجيل المحفظة.<br>
سيتم استبدال {fee} في السياسة بنسبة الرسوم.<br>
سيتم استبدال {period} بفترة السماح بالأيام.';
$string['unenrolself_notallowed'] = 'لم تتمكن من إلغاء تسجيلك في هذه المقرر.';
$string['unenrolselfconfirm'] = 'هل تريد فعلاً إلغاء تسجيلك من المقرر "{$a}"؟';
$string['unenrolselfenabled'] = 'تمكين إلغاء التسجيل الذاتي';
$string['unenrolselfenabled_desc'] = 'في حالة التمكين، يُسمح للمستخدمين بإلغاء تسجيل أنفسهم من المقرر الدراسي.';
$string['unenroluser'] = 'هل تريد حقًا إلغاء تسجيل "{$a->user}" من المقرر "{$a->course}"؟';
$string['unenrolusers'] = 'إلغاء تسجيل المستخدمين';
$string['unlimited'] = 'غير محدود';
$string['upload_coupons'] = 'كوبونات التحميل';
$string['upload_coupons_help'] = 'قم بتحميل الكوبونات في ملف CSV لإضافة أو تحرير كوبونات المحفظة بشكل مجمّع، يجب أن يحتوي ملف CSV على عمودين أساسيين:<br>
\' code \' : رمز الكوبون المراد إضافتها أو تحديثها.<br>
\' value \' : قيمة الكوبون ولا يجوز تركها 0 إلا إذا كان نوعها (تسجيل).<br>
والأعمدة الاختيارية:<br>
\' type \' : نوع الكوبون وأربع قيم مسموحة فقط (ثابتة أو نسبة مئوية أو فئة أو تسجيل).<br>
\' courses \' : يسري فقط عندما يكون النوع (تسجيل) ويجب أن يحتوي على الأسماء المختصرة للمقررات المطلوبة مفصولة بـ / .<br>
\' category \' : معرف الفئة التي تتوفر فيها الكوبون للاستخدام.<br>
\' maxusage \' : الحد الأقصى لاستخدام رمز الكوبون.<br>
\' validfrom \' : الطابع الزمني للتاريخ الذي تصبح فيه الكوبون متاحة للاستخدام.<br>
\' validto \' : الطابع الزمني للتاريخ الذي لن تصبح الكوبون متاحة بعده.<br>
\' maxperuser \' : الحد الأقصى للوقت الذي يمكن لمستخدم واحد أن يستخدم فيه كوبون.<br>
\' id \' : معرف الكوبون في حالة تحديثها.';
$string['upload_result'] = 'النتيجة';
$string['uploadcsvfilerequired'] = 'منفضلك إرفع ملف csv.';
$string['upperletters'] = 'حروف كبيرة (UPPER)';
$string['usedfrom'] = 'مستخدم من';
$string['usedto'] = 'استخدم في';
$string['usernotexist'] = 'المستخدم غير موجود';
$string['usernotfound'] = 'لم يتم العثور على مستخدم لديه هذا البريد الإلكتروني {$a}';

$string['validbalance'] = 'الرصيد الصالح للاستخدام';
$string['validfree'] = 'الهدايا المجانية الصالحة للاستخدام';
$string['validfrom'] = 'صالح من';
$string['validnonrefundable'] = 'غير القابل للاسترداد الصالح للاستخدام';
$string['validrefundable'] = 'القابل للاسترداد الصالح للاستخدام';
$string['validto'] = 'صالح حتى';
$string['value'] = 'المبلغ لكل معاملة';

$string['wallet'] = 'المحفظة';
$string['wallet:bulkedit'] = 'تحرير التسجيلات بشكل مجمّع في كافة المقررات الدراسية';
$string['wallet:config'] = 'تكوين حالات التسجيل في المحفظة';
$string['wallet:createcoupon'] = 'إنشاء كوبونات المحفظة';
$string['wallet:creditdebit'] = 'الائتمان والخصم للمستخدمين الآخرين';
$string['wallet:deletecoupon'] = 'حذف كوبون المحفظة';
$string['wallet:downloadcoupon'] = 'تنزيل كوبونات المحفظة';
$string['wallet:editcoupon'] = 'تحرير الكوبونات';
$string['wallet:enrolself'] = 'قم بشراء مقرر تدريبية من خلال مثيل محفظة التسجيل';
$string['wallet:manage'] = 'إدارة المستخدمين المسجلين';
$string['wallet:transaction'] = 'عرض جدول المعاملات';
$string['wallet:transfer'] = 'نقل رصيد المحفظة إلى مستخدم آخر';
$string['wallet:unenrol'] = 'إلغاء تسجيل المستخدمين من المقرر الدراسي';
$string['wallet:unenrolself'] = 'إلغاء التسجيل الذاتي من المقرر الدراسي';
$string['wallet:viewcoupon'] = 'عرض جدول كوبونات المحفظة';
$string['wallet:viewotherbalance'] = 'عرض رصيد المحفظة للآخرين';
$string['wallet_balance_coupons'] = 'الرصيد والكوبونات';
$string['wallet_discounts'] = 'خصومات رصيد المحفظة';
$string['wallet_finduser'] = 'إدارة محفظة مستخدم';
$string['wallet_latest'] = 'أحدث معاملاتك';
$string['wallet_opendashboard'] = 'فتح لوحة إدارة المحفظة';
$string['wallet_topup'] = 'شحن الرصيد';
$string['wallet_topuptitle'] = 'اشحن محفظتك';
$string['wallet_transfer'] = 'تحويل';
$string['wallet_yourbalance'] = 'رصيدك';
$string['walletbulk'] = 'تعديل طريقة التسجيل بالمحفظة في عدة مقررات';
$string['walletbulk_help'] = 'غيّر إعدادات طريقة التسجيل بالمحفظة في عدة مقررات دفعة واحدة، مثل السعر والتواريخ والقيود.';
$string['walletcashback'] = 'استرداد النقود مقابل استخدام المحفظة';
$string['walletcashback_desc'] = 'تمكين برنامج الاسترداد النقدي عبر الموقع بأكمله';
$string['walletcredit'] = 'رصيد المحفظة';
$string['walletonly'] = 'المحفظة فقط';
$string['walletsource'] = 'مصدر المحفظة';
$string['walletsource_help'] = 'اختر إما ربط المحفظة بمحفظة Tera الخارجية للتجارة الإلكترونية، أو مجرد استخدام المحفظة الداخلية في مودل';
$string['wallettab_manage'] = 'إدارة';
$string['wallettab_manage_help'] = 'للمديرين فقط. ابحث عن مستخدم لمعرفة رصيده، أو إضافة رصيد أو خصمه، أو فتح معاملاته. باقي الأدوات موجودة في لوحة إدارة المحفظة.';
$string['wallettab_overview'] = 'نظرة عامة';
$string['wallettab_transactions'] = 'المعاملات';
$string['welcometocourse'] = 'مرحبًا بك في {$a}';
$string['welcometocoursetext'] = 'مرحبًا بك في {$a->coursename}!

إذا لم تكن قد قمت بذلك بالفعل، فيجب عليك تعديل صفحة ملفك الشخصي حتى نتمكن من معرفة المزيد عنك:

{$a->profileurl}';
$string['wordpress_notice'] = 'تنبيه بانتهاء الدعم:';
$string['wordpress_notice_desc'] = 'لم تعد هذه الإضافة تدعم إضافة MooWallet الخاصة بووردبريس ولا أي وظائف تتعلق بالربط بين مودل ووردبريس، ويُفضل اختيار مودل مصدرًا للمحفظة.';
$string['wordpress_secretkey'] = 'المفتاح السري';
$string['wordpress_secretkey_help'] = 'يجب على المشرف إضافة أي قيمة هنا ونفس القيمة في إعداد moo-wallet في موقع Wordpress.';
$string['wordpressloggins'] = 'تسجيل دخول/خروج المستخدم من ووردبريس';
$string['wordpressloggins_desc'] = 'إذا كان المستخدمون الممكّنون قد قاموا بتسجيل الدخول والخروج من موقع ووردبريس عندما قاموا بتسجيل الدخول أو الخروج من مودل. (لاحظ أن هذه طريقة واحدة فقط)';
$string['wordpressurl'] = 'عنوان URL الخاص بـWordpress';
$string['wordpressurl_desc'] = 'عنوان url الخاص بـ WordPress مع إضافة woo-wallet (محفظة tera) عليه';
$string['wrongemailformat'] = 'تنسيق بريد إلكتروني خاطئ.';

$string['youhavebalance'] = 'لديك رصيد:';
