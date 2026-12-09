{{--
    Language defaults for the JavaScript plugins (DataTables, Select2).
    Included after the plugin bundles and before page scripts, so every
    table and select on the page picks them up.
--}}
<script>
    window.APP_LOCALE = @js(app()->getLocale());
    window.APP_DIR = @js(isRtlDirection() ? 'rtl' : 'ltr');

    // Used by appText() in scripts.bundle.js (shared add/edit/delete helpers).
    window.APP_I18N = {
        'Add': @js(__('Add')),
        'Edit': @js(__('Edit')),
        'Show': @js(__('Show')),
        'Oops,there were an errors...': @js(__('Oops,there were an errors...')),
        'Are you sure?': @js(__('Are you sure?')),
        "You won't be able to revert this!": @js(__("You won't be able to revert this!")),
        'Yes, delete it!': @js(__('Yes, delete it!')),
        'Cancel': @js(__('Cancel')),
        'Your item has been removed': @js(__('Your item has been removed'))
    };

    @if(app()->isLocale('ar'))
    if (window.jQuery && $.fn.dataTable) {
        $.extend(true, $.fn.dataTable.defaults, {
            language: {
                emptyTable: 'لا توجد بيانات في الجدول',
                info: 'عرض _START_ إلى _END_ من أصل _TOTAL_ سجل',
                infoEmpty: 'لا توجد سجلات',
                infoFiltered: '(من أصل _MAX_ سجل)',
                lengthMenu: 'عرض _MENU_ سجل',
                loadingRecords: 'جارٍ التحميل…',
                processing: '<span class="spinner-border w-15px h-15px text-muted align-middle me-2"></span> <span class="text-gray-600">جارٍ التحميل…</span>',
                search: 'بحث:',
                zeroRecords: 'لا توجد سجلات مطابقة',
                aria: {
                    sortAscending: ': ترتيب تصاعدي',
                    sortDescending: ': ترتيب تنازلي'
                }
            }
        });
    }

    if (window.jQuery && $.fn.select2) {
        $.fn.select2.defaults.set('dir', 'rtl');
        $.fn.select2.defaults.set('language', {
            errorLoading: function () { return 'تعذّر تحميل النتائج'; },
            inputTooLong: function (args) { return 'احذف ' + (args.input.length - args.maximum) + ' من الحروف'; },
            inputTooShort: function (args) { return 'اكتب ' + (args.minimum - args.input.length) + ' حرف أو أكثر'; },
            loadingMore: function () { return 'جارٍ تحميل المزيد…'; },
            maximumSelected: function (args) { return 'يمكنك اختيار ' + args.maximum + ' عنصر فقط'; },
            noResults: function () { return 'لا توجد نتائج'; },
            searching: function () { return 'جارٍ البحث…'; },
            removeAllItems: function () { return 'إزالة الكل'; },
            removeItem: function () { return 'إزالة'; },
            search: function () { return 'بحث'; }
        });
    }

    if (window.flatpickr && flatpickr.localize) {
        flatpickr.localize({
            weekdays: {
                shorthand: ['أحد', 'اثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة', 'سبت'],
                longhand: ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت']
            },
            months: {
                shorthand: ['كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'],
                longhand: ['كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول']
            },
            firstDayOfWeek: 0,
            // Keep the English separator: the list filters split date ranges on "to".
            rangeSeparator: ' to ',
            weekAbbreviation: 'أسبوع',
            scrollTitle: 'مرّر للزيادة',
            toggleTitle: 'اضغط للتبديل',
            amPM: ['ص', 'م'],
            yearAriaLabel: 'السنة',
            monthAriaLabel: 'الشهر',
            hourAriaLabel: 'الساعة',
            minuteAriaLabel: 'الدقيقة',
            time_24hr: false
        });
    }

    if (window.Dropzone && Dropzone.options) {
        // Dropzone 5.9 has no global defaults hook; Dropzone.options.<elementId> is merged
        // into every Dropzone created on that element. The inbound and outbound forms
        // both upload through <div id="dropzone">.
        Dropzone.options.dropzone = Object.assign(Dropzone.options.dropzone || {}, {
            dictDefaultMessage: 'اسحب الملفات إلى هنا لرفعها',
            dictFallbackMessage: 'متصفحك لا يدعم رفع الملفات بالسحب والإفلات.',
            dictFileTooBig: 'حجم الملف كبير جدًا (@{{filesize}} ميغابايت). الحد الأقصى: @{{maxFilesize}} ميغابايت.',
            dictInvalidFileType: 'لا يمكن رفع ملفات من هذا النوع.',
            dictResponseError: 'استجاب الخادم بالرمز @{{statusCode}}.',
            dictCancelUpload: 'إلغاء الرفع',
            dictUploadCanceled: 'تم إلغاء الرفع.',
            dictCancelUploadConfirmation: 'هل تريد إلغاء هذا الرفع؟',
            dictRemoveFile: 'إزالة الملف',
            dictMaxFilesExceeded: 'لا يمكنك رفع المزيد من الملفات.'
        });
    }

    if (window.Swal && Swal.mixin) {
        // Default button labels when a page does not set its own.
        window.Swal = Swal.mixin({
            confirmButtonText: 'حسنًا',
            cancelButtonText: 'إلغاء',
            denyButtonText: 'لا'
        });
    }
    @endif
</script>
