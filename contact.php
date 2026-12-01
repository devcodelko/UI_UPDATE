<?php
$currentPage = 'contact';

require_once __DIR__ . '/includes/db.php';
$settings = get_data('settings');
$pageHeader = get_page_header('contact');

$pageTitle = 'Contact Us | Varion Consulting - Connect With Our Experts';
$pageDesc = 'Get in touch with Varion Consulting for expert technology consulting, enterprise solutions, and strategic advisory. Offices in Lucknow and Mumbai.';
$pageKeywords = 'Contact Varion Consulting, Varion Advisors Office, Lucknow Office, Mumbai Office, IT Consultation, Enterprise Tech Support, Hire Varion Advisors';

$formSuccess = false;
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $rawPhone = trim($_POST['phone'] ?? '');
    $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
    if (strlen($cleanPhone) === 12 && substr($cleanPhone, 0, 2) === '91') {
        $cleanPhone = substr($cleanPhone, 2);
    } elseif (strlen($cleanPhone) === 11 && substr($cleanPhone, 0, 1) === '0') {
        $cleanPhone = substr($cleanPhone, 1);
    }
    $phone = !empty($cleanPhone) ? ('+91 ' . $cleanPhone) : '';

    $subject = trim($_POST['subject'] ?? 'General Inquiry');
    $message = trim($_POST['message'] ?? '');

    if (empty($name)) {
        $formError = 'Please enter your Full Name.';
    } elseif (!preg_match("/^[a-zA-Z\s\.\'\-]{2,60}$/", $name)) {
        $formError = 'Please enter a valid Full Name (letters, spaces, and dots/hyphens only, 2 to 60 characters).';
    } elseif (empty($email)) {
        $formError = 'Please provide your Email Address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/', $email)) {
        $formError = 'Please provide a valid email address (e.g. name@domain.com).';
    } elseif (!empty($rawPhone) && (!preg_match('/^[6-9][0-9]{9}$/', $cleanPhone) || strlen($cleanPhone) !== 10)) {
        $formError = 'Please enter a valid 10-digit Indian Mobile Number (starting with 6, 7, 8, or 9), or leave the phone field blank.';
    } elseif (empty($message)) {
        $formError = 'Please enter your Message.';
    } elseif (strlen($message) < 10) {
        $formError = 'Your message must be at least 10 characters long.';
    } else {
        $newMsg = [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'subject' => $subject,
            'message' => $message,
            'date' => date('Y-m-d H:i')
        ];
        $savedMsg = save_item('messages', $newMsg);
        $isNewsletter = ($name === 'Newsletter Subscriber' || stripos($subject, 'Newsletter Subscription') !== false);
        if ($isNewsletter) {
            add_notification(
                'newsletter',
                'New Newsletter Subscriber',
                $email . ' subscribed to newsletter updates.',
                'messages',
                ['ref_id' => $savedMsg['id'] ?? null, 'sender_email' => $email]
            );
        } else {
            $previewSub = !empty($subject) ? $subject : $message;
            $previewSub = function_exists('mb_strimwidth') ? mb_strimwidth($previewSub, 0, 48, '...') : (strlen($previewSub) > 48 ? substr($previewSub, 0, 45) . '...' : $previewSub);
            add_notification(
                'contact',
                'New Contact Inquiry',
                $name . ' — ' . $previewSub,
                'messages',
                ['ref_id' => $savedMsg['id'] ?? null, 'sender_name' => $name, 'sender_email' => $email]
            );
        }
        $formSuccess = true;
        // Reset form inputs on success
        $name = $email = $phone = $cleanPhone = $rawPhone = $subject = $message = '';
        $_POST = [];
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$sitePhone = $settings['phone'] ?? '+91 92364 54882';
$sitePhoneRaw = $settings['phone_raw'] ?? '+919236454882';
$phoneLucknow = $settings['phone_lucknow'] ?? '+91 92364 54882';
$phoneLucknowRaw = $settings['phone_lucknow_raw'] ?? (!empty($phoneLucknow) ? ('+' . preg_replace('/[^0-9]/', '', $phoneLucknow)) : $sitePhoneRaw);
$phoneMumbai = $settings['phone_mumbai'] ?? '+91 92364 54882';
$phoneMumbaiRaw = $settings['phone_mumbai_raw'] ?? (!empty($phoneMumbai) ? ('+' . preg_replace('/[^0-9]/', '', $phoneMumbai)) : $sitePhoneRaw);
$siteEmail = $settings['email'] ?? 'info@varionadvisors.com';
$corpAddress = $settings['corporate_address'] ?? "7th Floor, Summit Building, Vibhuti Khand, Gomti Nagar, Lucknow- 226010";
$regAddress = $settings['registered_address'] ?? "2101, Farukh Umer Bhai Marg, Mumbai - 440001";
?>

<!--  Start header  -->
    <section class="tc-innerHeader-st2">
        <div class="container">
            <div class="content col-lg-7 mx-auto">
                <div class="section-head style-16 text-center">
                    <h6 class="sub-title mx-auto"> <?= htmlspecialchars($pageHeader['subtitle'] ?? 'contact us'); ?> </h6>
                    <h2> <?= htmlspecialchars($pageHeader['title'] ?? 'Let’s Start Working Together. Get in Touch'); ?> </h2>
                    <?php if (!empty($pageHeader['desc'])): ?>
                        <p class="mt-3 text-muted max-w-700 mx-auto"><?= htmlspecialchars($pageHeader['desc']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <img src="assets/img/ch_circs.png" alt="" class="bg">
    </section>
    <!--  End header  -->

    <!--Contents-->
    <main class="">

        <!--  Start contact  -->
        <section class="tc-contact-st13">
            <div class="container">
                <div class="row">
                    <div class="col-lg-7">
                        <div class="contact-info">
                            <div class="row">
                                <div class="col-lg-7">
                                    <div class="item">
                                        <div class="icon">
                                            <img src="assets/img/icons/cn1.svg" alt="">
                                        </div>
                                        <div class="cont">
                                            <small> Contact Phone </small>
                                            <div class="text"> <a href="tel:<?= htmlspecialchars($phoneLucknowRaw); ?>"><?= htmlspecialchars($phoneLucknow); ?> (Lucknow)</a>
                                            </div>
                                            <div class="text"> <a href="tel:<?= htmlspecialchars($phoneMumbaiRaw); ?>"><?= htmlspecialchars($phoneMumbai); ?> (Mumbai)</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-5">
                                    <a href="mailto:<?= htmlspecialchars($siteEmail); ?>" class="item">
                                        <div class="icon">
                                            <img src="assets/img/icons/cn2.svg" alt="">
                                        </div>
                                        <div class="cont">
                                            <small> Contact Mail </small>
                                            <div class="text"> <?= htmlspecialchars($siteEmail); ?> </div>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-lg-7">
                                    <div class="item">
                                        <div class="icon">
                                            <img src="assets/img/icons/cn3.svg" alt="">
                                        </div>
                                        <div class="cont">
                                            <small> Lucknow Office </small>
                                            <div class="text"> <?= htmlspecialchars($corpAddress); ?> </div>
                                            <div class="text mt-1"> <a href="tel:<?= htmlspecialchars($phoneLucknowRaw); ?>" class="color-orange4"><i
                                                        class="fal fa-phone-alt me-1"></i> <?= htmlspecialchars($phoneLucknow); ?> </a> </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-5">
                                    <div class="item">
                                        <div class="icon">
                                            <img src="assets/img/icons/cn3.svg" alt="">
                                        </div>
                                        <div class="cont">
                                            <small> Mumbai Office </small>
                                            <div class="text"> <?= htmlspecialchars($regAddress); ?> </div>
                                            <div class="text mt-1"> <a href="tel:<?= htmlspecialchars($phoneMumbaiRaw); ?>" class="color-orange4"><i
                                                        class="fal fa-phone-alt me-1"></i> <?= htmlspecialchars($phoneMumbai); ?> </a> </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <h6 class="fw-bold mt-3"> Contact Us Have a Cool Project? <a
                                href="mailto:<?= htmlspecialchars($siteEmail); ?>" class="color-orange4"> Get in Touch! </a> </h6>
                    </div>
                    <div class="col-lg-5">
                        <div class="contact-form mt-5 mt-lg-0">
                            <style>
                                .contact-form .form-control:focus {
                                    border-bottom-color: #f26522 !important;
                                    box-shadow: none !important;
                                }
                                .contact-form .form-control.is-invalid {
                                    border-bottom: 2px solid #dc2626 !important;
                                    background-color: transparent !important;
                                    box-shadow: none !important;
                                }
                                .contact-form .form-control.is-valid {
                                    border-bottom: 2px solid #16a34a !important;
                                    background-color: transparent !important;
                                    box-shadow: none !important;
                                }
                                .contact-form .invalid-feedback {
                                    display: none;
                                    font-size: 13px;
                                    font-weight: 500;
                                    color: #dc2626;
                                    margin-top: 5px;
                                    text-align: left;
                                }
                                .contact-form .is-invalid ~ .invalid-feedback,
                                .contact-form .invalid-feedback.d-block {
                                    display: block;
                                }
                                .contact-form .phone-field-wrap .phone-country-badge {
                                    position: absolute;
                                    left: 24px;
                                    top: 15px;
                                    display: inline-flex;
                                    align-items: center;
                                    gap: 6px;
                                    z-index: 5;
                                    pointer-events: none;
                                    line-height: 20px;
                                }
                                .contact-form .phone-field-wrap .phone-country-badge .phone-flag-svg {
                                    border-radius: 2px;
                                    box-shadow: 0 0 1px rgba(0,0,0,0.4);
                                    vertical-align: middle;
                                }
                                .contact-form .phone-field-wrap .phone-country-badge .phone-code-val {
                                    font-size: 14px;
                                    font-weight: 600;
                                    color: #1e293b;
                                    letter-spacing: 0.3px;
                                }
                                .contact-form .phone-field-wrap .phone-country-badge::after {
                                    content: "";
                                    display: inline-block;
                                    width: 1px;
                                    height: 14px;
                                    background-color: #cbd5e1;
                                    margin-left: 4px;
                                    vertical-align: middle;
                                }
                                .contact-form .phone-field-wrap input#contact_phone {
                                    padding-inline-start: 86px !important;
                                }
                            </style>
                            <h5 class="fw-bold mb-2"> Let's make something great together! </h5>
                            <p class="text-muted mb-4 fs-14px">Get in touch with us to see how we can help you</p>

                            <?php if ($formSuccess): ?>
                                <div class="alert alert-success d-flex align-items-center mb-4" role="alert">
                                    <i class="fas fa-check-circle fs-4 me-3 text-success"></i>
                                    <div>
                                        <strong>Message Sent Successfully!</strong><br>
                                        Thank you for reaching out. Our advisory team will review your message and respond shortly.
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($formError)): ?>
                                <div class="alert alert-danger mb-4 d-flex align-items-center" role="alert">
                                    <i class="fas fa-exclamation-triangle fs-5 me-2 text-danger"></i>
                                    <div><?= htmlspecialchars($formError); ?></div>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="contact" id="contact-inquiry-form" class="needs-validation" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                                <div class="form-group mb-3 position-relative">
                                    <span class="icon"> <i class="fal fa-user"></i> </span>
                                    <input type="text" name="name" id="contact_name" placeholder="Full Name *" class="form-control" required minlength="2" maxlength="60" value="<?= htmlspecialchars($_POST['name'] ?? ''); ?>">
                                    <div class="invalid-feedback" id="contact-name-error"><i class="fas fa-info-circle me-1"></i> Please enter your name (letters only, at least 2 characters).</div>
                                </div>
                                <div class="form-group mb-3 position-relative">
                                    <span class="icon"> <i class="fal fa-envelope"></i> </span>
                                    <input type="email" name="email" id="contact_email" placeholder="E-mail Address *" class="form-control" required maxlength="100" value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>">
                                    <div class="invalid-feedback" id="contact-email-error"><i class="fas fa-info-circle me-1"></i> Please enter a valid email address (e.g. name@domain.com).</div>
                                </div>
                                <div class="form-group mb-3 position-relative phone-field-wrap">
                                    <span class="icon"> <i class="fal fa-phone-alt"></i> </span>
                                    <span class="phone-country-badge">
                                        <svg class="phone-flag-svg" width="16" height="11" viewBox="0 0 900 600" aria-hidden="true">
                                            <rect width="900" height="200" fill="#FF9933"/>
                                            <rect y="200" width="900" height="200" fill="#FFFFFF"/>
                                            <rect y="400" width="900" height="200" fill="#128807"/>
                                            <circle cx="450" cy="300" r="70" fill="none" stroke="#000088" stroke-width="14"/>
                                        </svg>
                                        <span class="phone-code-val">+91</span>
                                    </span>
                                    <input type="tel" name="phone" id="contact_phone" placeholder="10-digit Mobile Number (Optional)" class="form-control" maxlength="10" minlength="10" pattern="[6-9][0-9]{9}" inputmode="numeric" value="<?= htmlspecialchars($cleanPhone ?? ''); ?>">
                                    <div class="invalid-feedback" id="contact-phone-error"><i class="fas fa-info-circle me-1"></i> If provided, please enter a valid 10-digit Indian mobile number (starting with 6, 7, 8, or 9).</div>
                                </div>
                                <div class="form-group mb-3 position-relative">
                                    <span class="icon"> <i class="fal fa-info-circle"></i> </span>
                                    <input type="text" name="subject" id="contact_subject" placeholder="Subject (Optional)" class="form-control" maxlength="100" value="<?= htmlspecialchars($_POST['subject'] ?? ''); ?>">
                                </div>
                                <div class="form-group mb-3 position-relative">
                                    <span class="icon"> <i class="fal fa-pen"></i> </span>
                                    <textarea name="message" id="contact_message" rows="5" placeholder="Your Message * (Minimum 10 characters)" class="form-control" required minlength="10" maxlength="2000"><?= htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                                    <div class="invalid-feedback" id="contact-msg-error"><i class="fas fa-info-circle me-1"></i> Please enter your message (at least 10 characters).</div>
                                </div>
                                <div class="form-group mt-4">
                                    <button type="submit" id="btn_submit_contact" class="butn bg-orange4 hover-bg-blue2 rounded-pill text-white border-0 px-4 py-2">
                                        <span> Send Message <i class="fal fa-paper-plane ms-2"></i></span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!--  Start contact  -->

        <!--  Start map  -->
        <section class="tc-map-st13">
            <iframe class="map"
                src="https://maps.google.com/maps?q=Varion+Advisors+Analytics,+7th+Floor,+Rohtas+Summit+Building,+Vibhuti+Khand,+Gomti+Nagar,+Lucknow,+Uttar+Pradesh+226010&t=&z=16&ie=UTF8&iwloc=&output=embed"
                width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"></iframe>
        </section>
        <!--  End map  -->

    </main>
    <!--End-Contents-->

<?php
$extraScripts = <<<'SCRIPT'
<script>
    (function () {
        'use strict';

        const form = document.getElementById('contact-inquiry-form');
        if (!form) return;

        const nameInput = document.getElementById('contact_name');
        const emailInput = document.getElementById('contact_email');
        const phoneInput = document.getElementById('contact_phone');
        const msgInput = document.getElementById('contact_message');

        const nameRegex = /^[A-Za-z\s\.\'\-]{2,60}$/;
        const emailRegex = /^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/;

        phoneInput.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9+\s\-]/g, '');
            if (this.value.trim() !== '') {
                validatePhone(false);
            } else {
                phoneInput.classList.remove('is-invalid', 'is-valid');
            }
        });

        function validateName(showFeedback = true) {
            const val = nameInput.value.trim();
            const isValid = nameRegex.test(val) && !/^(.)\1{4,}$/.test(val);
            if (showFeedback) {
                if (isValid) {
                    nameInput.classList.remove('is-invalid');
                    nameInput.classList.add('is-valid');
                } else {
                    nameInput.classList.remove('is-valid');
                    nameInput.classList.add('is-invalid');
                }
            }
            return isValid;
        }

        function validateEmail(showFeedback = true) {
            const val = emailInput.value.trim();
            const isValid = emailRegex.test(val);
            if (showFeedback) {
                if (isValid) {
                    emailInput.classList.remove('is-invalid');
                    emailInput.classList.add('is-valid');
                } else {
                    emailInput.classList.remove('is-valid');
                    emailInput.classList.add('is-invalid');
                }
            }
            return isValid;
        }

        function validatePhone(showFeedback = true) {
            const val = phoneInput.value.trim();
            if (val === '') {
                if (showFeedback) phoneInput.classList.remove('is-invalid', 'is-valid');
                return true;
            }
            // Strictly 10-digit Indian mobile number
            const isValid = /^[6-9]\d{9}$/.test(val);
            if (showFeedback) {
                if (isValid) {
                    phoneInput.classList.remove('is-invalid');
                    phoneInput.classList.add('is-valid');
                } else {
                    phoneInput.classList.remove('is-valid');
                    phoneInput.classList.add('is-invalid');
                }
            }
            return isValid;
        }

        function validateMessage(showFeedback = true) {
            const val = msgInput.value.trim();
            const isValid = val.length >= 10 && val.length <= 2000;
            if (showFeedback) {
                if (isValid) {
                    msgInput.classList.remove('is-invalid');
                    msgInput.classList.add('is-valid');
                } else {
                    msgInput.classList.remove('is-valid');
                    msgInput.classList.add('is-invalid');
                }
            }
            return isValid;
        }

        nameInput.addEventListener('blur', () => validateName(true));
        nameInput.addEventListener('input', () => {
            if (nameInput.classList.contains('is-invalid')) validateName(true);
        });

        emailInput.addEventListener('blur', () => validateEmail(true));
        emailInput.addEventListener('input', () => {
            if (emailInput.classList.contains('is-invalid')) validateEmail(true);
        });

        phoneInput.addEventListener('input', function() {
            let v = this.value.replace(/\D/g, '');
            if (v.length === 12 && v.startsWith('91')) {
                v = v.substring(2);
            } else if (v.length === 11 && v.startsWith('0')) {
                v = v.substring(1);
            }
            this.value = v.slice(0, 10);
            if (phoneInput.classList.contains('is-invalid')) validatePhone(true);
        });
        phoneInput.addEventListener('blur', () => validatePhone(true));

        msgInput.addEventListener('blur', () => validateMessage(true));
        msgInput.addEventListener('input', () => {
            if (msgInput.classList.contains('is-invalid')) validateMessage(true);
        });

        form.addEventListener('submit', function (e) {
            const isNameValid = validateName(true);
            const isEmailValid = validateEmail(true);
            const isPhoneValid = validatePhone(true);
            const isMsgValid = validateMessage(true);

            if (!isNameValid || !isEmailValid || !isPhoneValid || !isMsgValid) {
                e.preventDefault();
                e.stopPropagation();

                const firstInvalid = form.querySelector('.is-invalid');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof firstInvalid.focus === 'function') {
                        firstInvalid.focus();
                    }
                }
                return false;
            }
        });
    })();
</script>
SCRIPT;

require_once __DIR__ . '/includes/footer.php';
?>
