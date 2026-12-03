<?php
/**
 * Varion Consulting - Admin Footer Component
 */
?>
        </main>
        <!-- End Main Content -->

        <footer class="py-3 px-4 text-center text-muted border-top bg-white fs-13px admin-footer">
            <small>&copy; <?= date('Y'); ?> <strong>Varion Consulting</strong>. All Rights Reserved. Powered by Varion Custom CMS.</small>
        </footer>
    </div>

    <!-- Scripts -->
    <script src="../assets/js/jquery-3.0.0.min.js"></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Summernote Lite (Full Rich WYSIWYG Editor with Colors, Fonts, Alignment, Tables & Code View) -->
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
    <!-- CKEditor 5 Classic Build (Fallback) -->
    <script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>

    <!-- SweetAlert & Admin Smooth Interactions Controller -->
    <script>
    (function () {
        'use strict';

        // -------------------------------------------------------------
        // 0. Lightweight SweetAlert2 Fallback (Offline-Resilient)
        // -------------------------------------------------------------
        if (typeof window.Swal === 'undefined') {
            window.Swal = {
                fire: function (opts) {
                    opts = opts || {};
                    return new Promise(function (resolve) {
                        const isToast = !!opts.toast;
                        const icon = opts.icon || 'info';
                        const title = opts.title || '';
                        const text = opts.text || '';
                        const showCancel = !!opts.showCancelButton;
                        const confirmText = opts.confirmButtonText || 'OK';
                        const cancelText = opts.cancelButtonText || 'Cancel';
                        const timer = opts.timer || 0;

                        // Create modal overlay
                        const overlay = document.createElement('div');
                        overlay.className = isToast ? 'fallback-swal-toast-wrap' : 'fallback-swal-overlay';

                        const iconHtml = (icon === 'warning') ? '⚠️' : (icon === 'success' ? '✅' : (icon === 'error' ? '❌' : 'ℹ️'));

                        overlay.innerHTML = `
                            <div class="${isToast ? 'fallback-swal-toast' : 'fallback-swal-card'}">
                                <div class="fallback-swal-icon">${iconHtml}</div>
                                <div class="fallback-swal-body">
                                    <h4 class="fallback-swal-title">${title}</h4>
                                    ${text ? `<p class="fallback-swal-text">${text}</p>` : ''}
                                </div>
                                ${!isToast ? `
                                    <div class="fallback-swal-actions">
                                        ${showCancel ? `<button class="btn btn-secondary btn-sm px-3 fallback-cancel">${cancelText}</button>` : ''}
                                        <button class="btn btn-danger btn-sm px-3 ms-2 fallback-confirm">${confirmText}</button>
                                    </div>
                                ` : ''}
                            </div>
                        `;

                        document.body.appendChild(overlay);

                        function cleanup(confirmed) {
                            if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
                            resolve({ isConfirmed: confirmed });
                        }

                        if (isToast && timer > 0) {
                            setTimeout(() => cleanup(false), timer);
                        }

                        const cancelBtn = overlay.querySelector('.fallback-cancel');
                        if (cancelBtn) cancelBtn.addEventListener('click', () => cleanup(false));

                        const confirmBtn = overlay.querySelector('.fallback-confirm');
                        if (confirmBtn) confirmBtn.addEventListener('click', () => cleanup(true));

                        overlay.addEventListener('click', function (e) {
                            if (e.target === overlay && !opts.allowOutsideClick) {
                                cleanup(false);
                            }
                        });
                    });
                },
                showLoading: function () {
                    // Minimal loading indicator
                    const loader = document.createElement('div');
                    loader.id = 'fallbackLoadingOverlay';
                    loader.className = 'fallback-swal-overlay';
                    loader.innerHTML = `
                        <div class="fallback-swal-card text-center py-4">
                            <div class="spinner-border text-primary mb-3" role="status"></div>
                            <h5>Processing...</h5>
                            <p class="text-muted small mb-0">Please wait while your request is processed.</p>
                        </div>
                    `;
                    document.body.appendChild(loader);
                },
                close: function () {
                    const l = document.getElementById('fallbackLoadingOverlay');
                    if (l) l.remove();
                }
            };
        }

        // -------------------------------------------------------------
        // 1. Mobile Sidebar Toggle
        // -------------------------------------------------------------
        $('#toggleSidebarBtn').on('click', function() {
            $('#adminSidebar').toggleClass('show');
        });
        $('#closeSidebarBtn').on('click', function() {
            $('#adminSidebar').removeClass('show');
        });
        $(document).on('click', function(e) {
            if ($(window).width() < 992) {
                if (!$(e.target).closest('#adminSidebar, #toggleSidebarBtn').length) {
                    $('#adminSidebar').removeClass('show');
                }
            }
        });

        // -------------------------------------------------------------
        // 2. SweetAlert for Flash Messages (Save, Edit, Add, Send Results)
        // -------------------------------------------------------------
        const flashBox = document.getElementById('varionFlashData');
        if (flashBox) {
            const flashType = flashBox.getAttribute('data-type') || 'success';
            const flashMsg = flashBox.getAttribute('data-message') || '';
            const isSuccess = (flashType === 'success');
            const iconType = isSuccess ? 'success' : (flashType === 'danger' || flashType === 'error' ? 'error' : 'info');
            const titleText = isSuccess ? 'Action Successful!' : (iconType === 'error' ? 'Notice' : 'Information');

            Swal.fire({
                icon: iconType,
                title: titleText,
                text: flashMsg,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                showDenyButton: false,
                showCancelButton: false,
                timer: 3500,
                timerProgressBar: true,
                background: '#ffffff',
                customClass: {
                    popup: 'varion-swal-toast'
                }
            });
        }

        // -------------------------------------------------------------
        // 3. SweetAlert2 Confirmation for ALL Delete & Reset Actions
        // -------------------------------------------------------------
        // Remove legacy native confirm handlers
        $('[onclick*="confirm"]').removeAttr('onclick');

        $(document).on('click', 'a[href*="action=delete"], a[href*="action=delete_screenshot"], a[href*="action=restore_default_screenshots"], .btn-outline-danger, .btn-delete-confirm', function (e) {
            const targetUrl = $(this).attr('href');
            if (!targetUrl || targetUrl === '#' || targetUrl.startsWith('javascript:')) {
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            const isReset = targetUrl.indexOf('restore_default') !== -1;
            const isScreenshot = targetUrl.indexOf('delete_screenshot') !== -1;

            let title = 'Are you sure?';
            let text = 'This record will be permanently deleted from the database.';
            let confirmBtnText = '<i class="fas fa-trash-alt me-1"></i> Yes, Delete it!';
            let confirmColor = '#dc2626';

            if (isReset) {
                title = 'Reset Default Screenshots?';
                text = 'This will restore the original 12 showcase slides.';
                confirmBtnText = '<i class="fas fa-undo me-1"></i> Yes, Restore';
                confirmColor = '#0284c7';
            } else if (isScreenshot) {
                title = 'Remove Slide?';
                text = 'This screenshot will be removed from the 3D mobile slider.';
            }

            Swal.fire({
                title: title,
                text: text,
                icon: isReset ? 'question' : 'warning',
                showCancelButton: true,
                confirmButtonColor: confirmColor,
                cancelButtonColor: '#64748b',
                confirmButtonText: confirmBtnText,
                cancelButtonText: 'Cancel',
                reverseButtons: true,
                focusCancel: true,
                customClass: {
                    popup: 'varion-swal-modal',
                    actions: 'swal2-actions-custom',
                    confirmButton: 'btn btn-danger px-4 py-2',
                    cancelButton: 'btn btn-secondary px-4 py-2'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: isReset ? 'Restoring Defaults...' : 'Deleting Record...',
                        text: 'Please wait while the change is applied.',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    window.location.href = targetUrl;
                }
            });
        });

        // -------------------------------------------------------------
        // 4. SweetAlert2 Loading State for Form Submissions (Save, Edit, Add, Send)
        // -------------------------------------------------------------
        $(document).on('submit', 'form', function () {
            // Ignore GET search/filter forms and new window targets
            if (this.method && this.method.toUpperCase() === 'GET') {
                return;
            }
            if (this.target === '_blank') {
                return;
            }
            if (this.checkValidity && !this.checkValidity()) {
                return;
            }

            // Ensure all Summernote & CKEditor instances synchronize their data before submit
            if (typeof $.fn.summernote !== 'undefined') {
                $('.rich-editor, [data-editor="ckeditor"]').each(function () {
                    const $el = $(this);
                    try {
                        if ($el.data('summernote')) {
                            $el.val($el.summernote('code'));
                        }
                    } catch (e) {}
                });
            }
            if (window.activeCKEditors) {
                Object.keys(window.activeCKEditors).forEach(function (key) {
                    const ed = window.activeCKEditors[key];
                    if (ed && typeof ed.getData === 'function') {
                        ed.sourceElement.value = ed.getData();
                    }
                });
            }

            const submitBtn = $(this).find('button[type="submit"]');
            const btnText = submitBtn.text().trim();

            let title = 'Saving Changes...';
            if (/send/i.test(btnText)) {
                title = 'Sending Message...';
            } else if (/add|post|publish|create/i.test(btnText)) {
                title = 'Adding New Entry...';
            } else if (/update|edit/i.test(btnText)) {
                title = 'Updating Record...';
            }

            Swal.fire({
                title: title,
                text: 'Updating database & synchronizing files...',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        });

        // -------------------------------------------------------------
        // 5. Rich WYSIWYG Editor Integration (Summernote Lite & CKEditor)
        // -------------------------------------------------------------
        window.activeCKEditors = window.activeCKEditors || {};

        function initRichEditors() {
            const $richTextareas = $('.rich-editor, [data-editor="ckeditor"]');
            if (!$richTextareas.length) return;

            $richTextareas.each(function () {
                const $textarea = $(this);
                if ($textarea.data('editorInitialized')) return;

                // Priority 1: Summernote Lite (Full Color palette, Highlight, Font sizes, Underline, Alignment, Tables, Code view)
                if (typeof $.fn.summernote !== 'undefined') {
                    $textarea.data('editorInitialized', true);
                    $textarea.summernote({
                        placeholder: $textarea.attr('placeholder') || 'Write your formatted content here...',
                        tabsize: 2,
                        height: parseInt($textarea.data('height'), 10) || 350,
                        fontSizes: ['8', '9', '10', '11', '12', '13', '14', '15', '16', '18', '20', '22', '24', '28', '32', '36', '48', '64'],
                        toolbar: [
                            ['style', ['style']],
                            ['font', ['bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'clear']],
                            ['fontsize', ['fontsize']],
                            ['color', ['color']],
                            ['para', ['ul', 'ol', 'paragraph']],
                            ['table', ['table']],
                            ['insert', ['link', 'hr']],
                            ['view', ['fullscreen', 'codeview', 'undo', 'redo']]
                        ],
                        callbacks: {
                            onChange: function (contents) {
                                $textarea.val(contents);
                            }
                        }
                    });
                }
                // Priority 2: Classic CKEditor 5
                else if (typeof ClassicEditor !== 'undefined') {
                    $textarea.data('editorInitialized', true);
                    ClassicEditor.create(this, {
                        toolbar: [
                            'heading', '|',
                            'bold', 'italic', 'link', '|',
                            'bulletedList', 'numberedList', '|',
                            'outdent', 'indent', '|',
                            'insertTable', 'blockQuote', '|',
                            'undo', 'redo'
                        ]
                    }).then(function (editor) {
                        const editorKey = $textarea.attr('id') || $textarea.attr('name') || ('editor_' + Math.random().toString(36).substring(2, 7));
                        window.activeCKEditors[editorKey] = editor;
                        editor.model.document.on('change:data', function () {
                            $textarea.val(editor.getData());
                        });
                    }).catch(function (err) {
                        console.warn('CKEditor initialization notice:', err);
                    });
                }
                // Priority 3: Offline formatting toolbar
                else {
                    if ($textarea.data('fallbackToolbarInitialized')) return;
                    $textarea.data('fallbackToolbarInitialized', true);

                    const textarea = this;
                    const toolbar = document.createElement('div');
                    toolbar.className = 'fallback-editor-toolbar';
                    toolbar.innerHTML = `
                        <button type="button" data-tag="b" title="Bold"><b>B</b></button>
                        <button type="button" data-tag="i" title="Italic"><i>I</i></button>
                        <button type="button" data-tag="u" title="Underline"><u>U</u></button>
                        <button type="button" data-tag="h2" title="Heading 2">H2</button>
                        <button type="button" data-tag="h3" title="Heading 3">H3</button>
                        <button type="button" data-tag="ul" title="Bullet List">&bull; List</button>
                        <button type="button" data-tag="blockquote" title="Quote">&ldquo; Quote</button>
                        <button type="button" data-tag="a" title="Link"><i class="fas fa-link"></i> Link</button>
                        <small class="text-muted ms-auto align-self-center fst-italic">Standard Formatting</small>
                    `;

                    toolbar.querySelectorAll('button').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            const tag = this.getAttribute('data-tag');
                            const start = textarea.selectionStart;
                            const end = textarea.selectionEnd;
                            const selected = textarea.value.substring(start, end) || 'text';
                            let replacement = '';

                            if (tag === 'b') replacement = '<strong>' + selected + '</strong>';
                            else if (tag === 'i') replacement = '<em>' + selected + '</em>';
                            else if (tag === 'u') replacement = '<u>' + selected + '</u>';
                            else if (tag === 'h2') replacement = '<h2>' + selected + '</h2>';
                            else if (tag === 'h3') replacement = '<h3>' + selected + '</h3>';
                            else if (tag === 'ul') replacement = '<ul>\n  <li>' + selected + '</li>\n</ul>';
                            else if (tag === 'blockquote') replacement = '<blockquote>' + selected + '</blockquote>';
                            else if (tag === 'a') replacement = '<a href="https://">' + selected + '</a>';

                            textarea.setRangeText(replacement, start, end, 'end');
                            textarea.focus();
                        });
                    });

                    textarea.parentNode.insertBefore(toolbar, textarea);
                }
            });
        }

        // -------------------------------------------------------------
        // 6. Global Live Image File Input Previewer
        // -------------------------------------------------------------
        $(document).on('change', 'input[type="file"][accept*="image"]', function () {
            if (this.id === 'teamPhotoInput' || this.id === 'serviceImageInput' || this.multiple) return; // Handled specially with filename & dummy preview
            const file = this.files && this.files[0];
            if (!file || !file.type.match(/^image\//i)) return;

            const $input = $(this);
            const $container = $input.closest('.mb-3, .mb-4, .form-group, td, .col-md-6, .col-12');
            let $img = $container.find('img').first();
            
            if ($img.length) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    $img.attr('src', e.target.result);
                    $img.css({ 'display': 'inline-block' });
                };
                reader.readAsDataURL(file);
            }

            // Update filename label (only filename, never path)
            const $nameLabel = $container.find('[data-img-name], code').first();
            if ($nameLabel.length) {
                $nameLabel.text(file.name);
            }
            const $statusLabel = $container.find('[data-img-status]').first();
            if ($statusLabel.length) {
                $statusLabel.text('Selected Image:');
            }
        });

        // -------------------------------------------------------------
        // 7. Admin Header Notification Bell Actions & Live Polling
        // -------------------------------------------------------------
        (function initAdminNotifications() {
            const wrapper = document.getElementById('adminNotifWrapper');
            if (!wrapper) return;

            const csrf = wrapper.getAttribute('data-csrf') || '';
            const bellBtn = document.getElementById('adminNotificationBell');
            const badge = document.getElementById('adminNotifBadge');
            const headerCount = document.getElementById('adminNotifHeaderCount');
            const listBox = document.getElementById('adminNotifList');
            const markAllBtn = document.getElementById('adminNotifMarkAllBtn');
            const clearBtn = document.getElementById('adminNotifClearBtn');
            let lastKnownId = wrapper.getAttribute('data-latest-id') || '';

            function updateNotificationUI(data) {
                if (!data || !data.success) return;
                const unread = parseInt(data.unread_count || 0, 10);

                if (badge) {
                    if (unread > 0) {
                        badge.textContent = unread > 99 ? '99+' : unread;
                        badge.classList.remove('d-none');
                    } else {
                        badge.classList.add('d-none');
                    }
                }
                if (bellBtn) {
                    bellBtn.classList.toggle('has-unread', unread > 0);
                }
                if (headerCount) {
                    if (unread > 0) {
                        headerCount.textContent = unread + ' new';
                        headerCount.classList.remove('d-none');
                    } else {
                        headerCount.classList.add('d-none');
                    }
                }
                if (markAllBtn) {
                    markAllBtn.classList.toggle('d-none', unread === 0);
                }
                if (typeof data.html === 'string' && listBox) {
                    listBox.innerHTML = data.html;
                    const hasItems = !!listBox.querySelector('.admin-notif-item');
                    if (clearBtn) {
                        clearBtn.classList.toggle('d-none', !hasItems);
                    }
                }
            }

            if (markAllBtn) {
                markAllBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    fetch('notifications?action=mark_all_read&ajax=1&csrf_token=' + encodeURIComponent(csrf), {
                        method: 'POST',
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(r => r.json())
                    .then(updateNotificationUI)
                    .catch(() => {});
                });
            }

            if (clearBtn) {
                clearBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    fetch('notifications?action=clear_all&ajax=1&csrf_token=' + encodeURIComponent(csrf), {
                        method: 'POST',
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(r => r.json())
                    .then(updateNotificationUI)
                    .catch(() => {});
                });
            }

            // Poll silently every 15 seconds for live frontend submissions
            setInterval(function () {
                if (document.hidden) return;
                fetch('notifications?action=fetch&ajax=1', {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => {
                    if (!r.ok || r.redirected) return null;
                    return r.json();
                })
                .then(data => {
                    if (!data || !data.success) return;
                    if (data.latest_id && data.latest_id !== lastKnownId && !data.latest_is_read) {
                        lastKnownId = data.latest_id;
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'info',
                                title: data.latest_title || 'New Notification',
                                text: data.latest_message || '',
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                showDenyButton: false,
                                showCancelButton: false,
                                timer: 4500,
                                timerProgressBar: true,
                                background: '#ffffff',
                                customClass: { popup: 'varion-swal-toast' }
                            });
                        }
                    } else if (data.latest_id) {
                        lastKnownId = data.latest_id;
                    }
                    updateNotificationUI(data);
                })
                .catch(() => {});
            }, 15000);
        })();

        // Initialize on DOM ready and window load
        $(document).ready(function () {
            // Auto-relocate all modals directly to <body> so they are never trapped in parent stacking contexts
            $('.modal').appendTo('body');
            initRichEditors();
        });
        $(window).on('load', function () {
            initRichEditors();
        });
        setTimeout(initRichEditors, 400);

        // Shared Quick View Modal Controller
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.admin-quick-view-btn');
            if (!btn) return;
            var modalEl = document.getElementById('adminQuickViewModal');
            if (!modalEl || typeof bootstrap === 'undefined') return;
            var data = {};
            try {
                data = JSON.parse(btn.getAttribute('data-view') || '{}');
            } catch (err) {
                return;
            }

            document.getElementById('qvModalTitle').textContent = data.title || 'Details';
            var subEl = document.getElementById('qvModalSubtitle');
            if (data.subtitle) {
                subEl.textContent = data.subtitle;
                subEl.classList.remove('d-none');
            } else {
                subEl.textContent = '';
                subEl.classList.add('d-none');
            }

            var badgeEl = document.getElementById('qvModalBadge');
            if (data.badge) {
                badgeEl.textContent = data.badge;
                badgeEl.className = 'badge ms-2 ' + (data.badgeCls || 'bg-secondary');
                badgeEl.classList.remove('d-none');
            } else {
                badgeEl.classList.add('d-none');
            }

            var imgWrap = document.getElementById('qvImageWrap');
            var imgEl = document.getElementById('qvImage');
            if (data.image) {
                imgEl.src = data.image;
                imgEl.style.borderRadius = data.imageRound ? '50%' : '10px';
                imgWrap.classList.remove('d-none');
            } else {
                imgWrap.classList.add('d-none');
            }

            var fieldsGrid = document.getElementById('qvFieldsGrid');
            fieldsGrid.innerHTML = '';
            if (Array.isArray(data.fields) && data.fields.length > 0) {
                fieldsGrid.classList.remove('d-none');
                data.fields.forEach(function (f) {
                    if (!f || !f.label) return;
                    var col = document.createElement('div');
                    col.className = 'col-md-6';
                    var box = document.createElement('div');
                    box.className = 'p-2 px-3 rounded border bg-light h-100';
                    var lbl = document.createElement('div');
                    lbl.className = 'text-muted fs-11px text-uppercase fw-semibold';
                    lbl.textContent = f.label;
                    var val = document.createElement('div');
                    val.className = 'text-dark fw-medium fs-13px text-break mt-1';
                    val.textContent = (f.value !== undefined && f.value !== null && String(f.value).trim() !== '') ? String(f.value) : '—';
                    box.appendChild(lbl);
                    box.appendChild(val);
                    col.appendChild(box);
                    fieldsGrid.appendChild(col);
                });
            } else {
                fieldsGrid.classList.add('d-none');
            }

            var secWrap = document.getElementById('qvSections');
            secWrap.innerHTML = '';
            if (Array.isArray(data.sections)) {
                data.sections.forEach(function (sec) {
                    if (!sec) return;
                    var hasText = sec.text && String(sec.text).trim() !== '';
                    var hasList = Array.isArray(sec.list) && sec.list.length > 0;
                    var hasTags = Array.isArray(sec.tags) && sec.tags.length > 0;
                    if (!hasText && !hasList && !hasTags) return;

                    var block = document.createElement('div');
                    block.className = 'mb-3';
                    var h6 = document.createElement('h6');
                    h6.className = 'fw-bold text-dark fs-13px mb-2';
                    h6.textContent = sec.title || '';
                    block.appendChild(h6);

                    if (hasText) {
                        var p = document.createElement('div');
                        p.className = 'p-3 rounded border bg-white text-dark fs-13px lh-base';
                        p.style.whiteSpace = 'pre-line';
                        p.textContent = sec.text;
                        block.appendChild(p);
                    } else if (hasList) {
                        var ul = document.createElement('ul');
                        ul.className = 'list-group list-group-flush border rounded overflow-hidden';
                        sec.list.forEach(function (item) {
                            var li = document.createElement('li');
                            li.className = 'list-group-item fs-13px py-2';
                            li.textContent = String(item);
                            ul.appendChild(li);
                        });
                        block.appendChild(ul);
                    } else if (hasTags) {
                        var tagBox = document.createElement('div');
                        tagBox.className = 'd-flex flex-wrap gap-2';
                        sec.tags.forEach(function (t) {
                            var sp = document.createElement('span');
                            sp.className = 'badge bg-light text-dark border px-3 py-2 fw-medium fs-12px';
                            sp.textContent = String(t);
                            tagBox.appendChild(sp);
                        });
                        block.appendChild(tagBox);
                    }
                    secWrap.appendChild(block);
                });
            }

            var pubLink = document.getElementById('qvPublicLink');
            if (data.publicUrl) {
                pubLink.href = data.publicUrl;
                pubLink.classList.remove('d-none');
            } else {
                pubLink.classList.add('d-none');
            }

            var editLink = document.getElementById('qvEditLink');
            if (data.editUrl) {
                editLink.href = data.editUrl;
                editLink.classList.remove('d-none');
            } else {
                editLink.classList.add('d-none');
            }

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });

        // Shared Client-Side Table Column Sorter (for tables with data-sortable-table)
        document.querySelectorAll('table[data-sortable-table]').forEach(function (table) {
            var tbody = table.querySelector('tbody');
            var headers = table.querySelectorAll('th.sortable-th');
            if (!tbody || headers.length === 0) return;

            headers.forEach(function (th) {
                th.addEventListener('click', function () {
                    var rows = Array.from(tbody.querySelectorAll('tr:not(.empty-row)'));
                    if (rows.length <= 1) return;

                    var colIdx = parseInt(this.getAttribute('data-sort-col'), 10);
                    var sortType = this.getAttribute('data-sort-type') || 'text';
                    var currentDir = this.getAttribute('data-sort-dir') || '';
                    var nextDir = (currentDir === 'asc') ? 'desc' : 'asc';

                    headers.forEach(function (h) {
                        h.removeAttribute('data-sort-dir');
                        var ic = h.querySelector('.sort-icon');
                        if (ic) {
                            ic.className = 'fas fa-sort ms-1 sort-icon text-muted opacity-50';
                        }
                    });

                    this.setAttribute('data-sort-dir', nextDir);
                    var activeIcon = this.querySelector('.sort-icon');
                    if (activeIcon) {
                        activeIcon.className = 'fas fa-sort-' + (nextDir === 'asc' ? 'up' : 'down') + ' ms-1 sort-icon text-primary';
                    }

                    rows.sort(function (a, b) {
                        var cellA = a.children[colIdx];
                        var cellB = b.children[colIdx];
                        var rawA = cellA ? (cellA.getAttribute('data-sort') ?? cellA.textContent.trim()) : '';
                        var rawB = cellB ? (cellB.getAttribute('data-sort') ?? cellB.textContent.trim()) : '';

                        var cmp = 0;
                        if (sortType === 'number') {
                            cmp = (parseFloat(rawA) || 0) - (parseFloat(rawB) || 0);
                        } else {
                            cmp = String(rawA).localeCompare(String(rawB), undefined, { sensitivity: 'base' });
                        }
                        return nextDir === 'asc' ? cmp : -cmp;
                    });

                    rows.forEach(function (row) {
                        tbody.appendChild(row);
                    });
                });
            });
        });

        // In-Place AJAX Active/Inactive Table Toggle (Zero Page Reload / Zero Scroll Jump)
        document.addEventListener('click', function (e) {
            var toggleBtn = e.target.closest('a.admin-status-toggle');
            if (!toggleBtn) return;
            e.preventDefault();
            if (toggleBtn.dataset.busy === '1') return;

            toggleBtn.dataset.busy = '1';
            toggleBtn.style.opacity = '0.65';
            toggleBtn.style.pointerEvents = 'none';

            fetch(toggleBtn.href, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function (resp) {
                return resp.json().then(function (data) {
                    return { ok: resp.ok, data: data };
                });
            })
            .then(function (res) {
                var data = res.data || {};
                if (!res.ok || !data.ok) {
                    throw new Error(data.error || 'Unable to update status.');
                }

                var active = parseInt(data.is_active, 10) === 1;
                var activeLabel = data.label || (active ? (toggleBtn.getAttribute('data-active-label') || 'Active') : (toggleBtn.getAttribute('data-inactive-label') || 'Inactive'));
                toggleBtn.classList.toggle('is-active', active);
                toggleBtn.classList.toggle('is-inactive', !active);
                toggleBtn.setAttribute('aria-checked', active ? 'true' : 'false');
                toggleBtn.setAttribute('aria-label', activeLabel);
                toggleBtn.setAttribute('title', active ? (activeLabel + ' — Click to Turn Off') : (activeLabel + ' — Click to Turn On'));

                var lbl = toggleBtn.querySelector('.admin-status-label');
                if (lbl) {
                    lbl.textContent = activeLabel;
                }

                var td = toggleBtn.closest('td');
                if (td && td.hasAttribute('data-sort')) {
                    td.setAttribute('data-sort', active ? '1' : '0');
                }

                // Keep row Quick View button badge synchronized
                var tr = toggleBtn.closest('tr');
                if (tr) {
                    var pageBadge = tr.querySelector('.custom-page-status-badge');
                    if (pageBadge) {
                        pageBadge.textContent = active ? 'Published' : 'Draft';
                        pageBadge.className = 'badge custom-page-status-badge ' + (active ? 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' : 'bg-warning bg-opacity-10 text-dark border border-warning border-opacity-50');
                    }
                    var qvBtn = tr.querySelector('.admin-quick-view-btn');
                    if (qvBtn && qvBtn.getAttribute('data-view')) {
                        try {
                            var payload = JSON.parse(qvBtn.getAttribute('data-view'));
                            payload.badge = activeLabel;
                            payload.badgeCls = active ? 'bg-success' : 'bg-secondary';
                            qvBtn.setAttribute('data-view', JSON.stringify(payload));
                        } catch (err) {}
                    }
                }

                if (window.Swal && data.message) {
                    Swal.fire({
                        icon: 'success',
                        title: data.message,
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2000,
                        timerProgressBar: true,
                        background: '#ffffff',
                        customClass: { popup: 'varion-swal-toast' }
                    });
                }
            })
            .catch(function (err) {
                if (window.Swal) {
                    Swal.fire({
                        icon: 'error',
                        title: err.message || 'Status update failed',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                }
            })
            .finally(function () {
                delete toggleBtn.dataset.busy;
                toggleBtn.style.opacity = '';
                toggleBtn.style.pointerEvents = '';
            });
        });
    })();
    </script>

    <style>
        table[data-sortable-table] th.sortable-th {
            cursor: pointer;
            user-select: none;
            white-space: nowrap;
            transition: background-color 0.15s ease;
        }
        table[data-sortable-table] th.sortable-th:hover {
            background-color: #f1f5f9;
        }
    </style>

    <!-- Shared Quick View Modal -->
    <div class="modal fade" id="adminQuickViewModal" tabindex="-1" aria-labelledby="qvModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header bg-light py-3 px-4 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <div id="qvImageWrap" class="d-none flex-shrink-0">
                            <img id="qvImage" src="" alt="Preview" style="width: 52px; height: 52px; object-fit: cover; border: 1px solid #e2e8f0; background: #fff;">
                        </div>
                        <div>
                            <div class="d-flex align-items-center flex-wrap">
                                <h5 class="modal-title fw-bold text-dark mb-0 fs-16px" id="qvModalTitle">Details</h5>
                                <span class="badge ms-2 d-none" id="qvModalBadge"></span>
                            </div>
                            <div class="text-muted fs-12px mt-1 d-none" id="qvModalSubtitle"></div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3 d-none" id="qvFieldsGrid"></div>
                    <div id="qvSections"></div>
                </div>
                <div class="modal-footer bg-light px-4 py-3 border-top d-flex justify-content-between">
                    <a href="../" target="_blank" class="btn btn-sm btn-outline-secondary d-none" id="qvPublicLink">
                        <i class="fas fa-external-link-alt me-1"></i> Open Public Page
                    </a>
                    <div class="d-flex gap-2 ms-auto">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <a href="#" class="btn btn-primary-admin d-none" id="qvEditLink">
                            <i class="fas fa-edit me-1"></i> Edit
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
