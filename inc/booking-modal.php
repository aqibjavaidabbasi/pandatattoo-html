<?php
require_once __DIR__ . '/contentful.php';
require_once __DIR__ . '/sanitize.php';

$booking_modal_args = $booking_modal_args ?? [];
$is_inline = !empty($booking_modal_args['inline']);
$artist_id = wp_sanitize_text_field($booking_modal_args['artist_id'] ?? '');
$artist_name = (string) ($booking_modal_args['artist_name'] ?? '');
$artist_slug_for_js = '';
if (!empty($booking_modal_args['artist_slug'])) {
    $artist_slug_for_js = wp_sanitize_key($booking_modal_args['artist_slug']);
} elseif (!empty($_GET['artist'])) {
    $artist_slug_for_js = wp_sanitize_key($_GET['artist']);
} elseif ($artist_name !== '') {
    $artist_slug_for_js = cf_sanitize_title($artist_name);
}

$modal_artists = [];
foreach (cf_artists(['limit' => 50, 'order' => 'fields.artistName']) as $artist) {
    $slug = wp_sanitize_key($artist['slug'] ?? $artist['name'] ?? '');
    $name = trim((string) ($artist['name'] ?? ''));
    if ($slug === 'ashley') continue; // removed from the site
    if ($slug !== '' && $name !== '') $modal_artists[] = ['slug' => $slug, 'name' => $name];
}
if (empty($modal_artists)) {
    $modal_artists = [
        ['slug' => 'alex', 'name' => 'Alex'],
        ['slug' => 'dani-luz', 'name' => 'Dani Luz'],
        ['slug' => 'edwin', 'name' => 'Edwin'],
        ['slug' => 'ilay', 'name' => 'Ilay'],
        ['slug' => 'isabela', 'name' => 'Isabela'],
        ['slug' => 'nicole', 'name' => 'Nicole'],
        ['slug' => 'onyx', 'name' => 'Onyx'],
        ['slug' => 'panda', 'name' => 'Panda'],
        ['slug' => 'sophie', 'name' => 'Sophie'],
    ];
}
?>
<script>
    function bookingForm(isInlineMode = <?= $is_inline ? 'true' : 'false' ?>) {
        return {
            open: isInlineMode,
            step: 1,
            isLoading: false,
            selectedStyles: [],
            somethingDifferent: false,
            selectedGender: 'Male',
            bodyView: 'front',
            isImageView: false,
            selectedPositions: [],
			artistSlug: <?= json_encode($artist_slug_for_js, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
            artistLocked: <?= $artist_id !== '' ? 'true' : 'false' ?>,
            artists: <?= json_encode($modal_artists, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,

            init() {
                this.$watch('step', (value) => {
                    this.$nextTick(() => {
                        // Smoothly scroll all step form containers and modal containers to top
                        const scrollContainers = this.$el.querySelectorAll(
                            '.pt-form-fields, .pt-form-fields-step1, .pt-modal-right, .pt-modal-form, .pt-modal-container'
                        );
                        scrollContainers.forEach((el) => {
                            el.scrollTo({ top: 0, behavior: 'smooth' });
                            el.scrollTop = 0;
                        });
                        window.scrollTo({ top: 0, behavior: 'smooth' });

                        // Focus management for accessibility
                        const stepHeader = this.$el.querySelector('.pt-step-header h2, .pt-step-title');
                        if (stepHeader) {
                            stepHeader.focus({ preventScroll: true });
                        }
                    });
                });

                // Prevent zoom on input focus for mobile devices
                const handleInputFocus = () => {
                    const viewport = document.querySelector('meta[name="viewport"]');
                    if (viewport && window.innerWidth < 768) {
                        viewport.setAttribute('content', 'width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no');
                    }
                };

                const handleInputBlur = () => {
                    setTimeout(() => {
                        const viewport = document.querySelector('meta[name="viewport"]');
                        if (viewport && window.innerWidth < 768) {
                            viewport.setAttribute('content', 'width=device-width, initial-scale=1.0, user-scalable=yes');
                        }
                    }, 300);
                };

                // Add event listeners to all input fields
                this.$nextTick(() => {
                    const inputs = this.$el.querySelectorAll('input[type="text"], input[type="email"], input[type="tel"], textarea');
                    inputs.forEach(input => {
                        input.addEventListener('focus', handleInputFocus);
                        input.addEventListener('blur', handleInputBlur);
                    });
                });

                // iOS Safari lays position:fixed out against the layout viewport, which is
                // taller than what you can see once the toolbars are up — that is what cut the
                // Done button off. Measure the visual viewport and place the overlay in it.
                const vv = window.visualViewport;
                const setViewportBox = () => {
                    const st = document.documentElement.style;
                    st.setProperty('--pt-vh', ((vv && vv.height) || window.innerHeight) + 'px');
                    st.setProperty('--pt-vt', ((vv && vv.offsetTop) || 0) + 'px');
                };
                setViewportBox();
                window.addEventListener('resize', setViewportBox);
                window.addEventListener('orientationchange', setViewportBox);
                if (vv) {
                    vv.addEventListener('resize', setViewportBox);
                    vv.addEventListener('scroll', setViewportBox);
                }

                // Locking the page resets its scroll — put the user back where they were.
                let scrollBeforeOverlay = 0;

                this.$watch('isImageView', (value) => {
                    if (value) {
                        scrollBeforeOverlay = window.scrollY;
                    }
                    // The page behind must not scroll: on iOS that scroll is what shows and
                    // hides the toolbars, resizing the area the overlay has to fit into. It
                    // also produced a scrollbar that appeared to do nothing.
                    document.body.classList.toggle('pt-body-overlay-open', value);
                    // <html> is the scroller here, and body's overflow does not
                    // propagate to it because the theme sets html's own overflow.
                    document.documentElement.classList.toggle('pt-body-overlay-open', value);
                    if (value) {
                        setViewportBox();
                    }
                    if (!value) {
                        // When closing image view, reset viewport scale
                        handleInputBlur();
                        requestAnimationFrame(() => window.scrollTo(0, scrollBeforeOverlay));
                    }
                });
            },

            togglePosition(part) {
                if (this.selectedPositions.includes(part)) {
                    this.selectedPositions = this.selectedPositions.filter(p => p !== part);
                } else {
                    this.selectedPositions.push(part);
                }
            },

            toast: { show: false, message: '', type: 'success' },

            showToast(msg, type = 'success') {
                this.toast.message = msg;
                this.toast.type = type;
                this.toast.show = true;
                setTimeout(() => { this.toast.show = false; }, 4000);
            },

            validateStep(stepRef) {
                if (stepRef === 'step3') {
                    let genderChecked = document.querySelector('input[name="gender"]:checked');
                    if (!genderChecked) {
                        this.showToast('Please select a Gender (Male / Female).', 'error');
                        return false;
                    }
                    let sizeChecked = document.querySelector('input[name="size"]:checked');
                    if (!sizeChecked) {
                        this.showToast('Please select a Tattoo Size.', 'error');
                        return false;
                    }
                    let colorChecked = document.querySelector('input[name="color"]:checked');
                    if (!colorChecked) {
                        this.showToast('Please select Color or Black/White.', 'error');
                        return false;
                    }
                    if (this.selectedPositions.length === 0) {
                        this.showToast('Please select at least one body part on the interactive map.', 'error');
                        return false;
                    }
                    if (!this.artistSlug) {
                        this.showToast('Please select an artist or choose "No Preference".', 'error');
                        return false;
                    }
                    return true;
                }
                if (stepRef === 'step1') {
                    if (this.selectedStyles.length === 0 && !this.somethingDifferent) {
                        this.showToast('Please select at least one tattoo style.', 'error');
                        return false;
                    }
                    return true;
                }
                if (stepRef === 'step2') {
                    if (this.selectedGender === '') {
                        this.showToast('Please select a gender for the body map.', 'error');
                        return false;
                    }
                    if (this.selectedPositions.length === 0) {
                        this.showToast('Please select at least one body position on the interactive map.', 'error');
                        return false;
                    }
                    // Validate tattoo description
                    let descriptionField = document.querySelector('textarea[name="tattooDescription"]');
                    let description = descriptionField ? descriptionField.value.trim() : '';
                    if (!description) {
                        this.showToast('Please describe your tattoo idea.', 'error');
                        return false;
                    }
                    if (description.length < 10) {
                        this.showToast('Please provide at least 10 characters for the tattoo description.', 'error');
                        return false;
                    }
                    return true;
                }

                let container = this.$refs[stepRef];
                let invalidInput = Array.from(container.querySelectorAll('input:invalid, textarea:invalid, select:invalid'))[0];
                if (invalidInput) {
                    invalidInput.reportValidity();
                    return false;
                }
                return true;
            },

            async submitForm() {
                let form = document.getElementById('wp-booking-form');
                let data = new FormData(form);				
                data.append('artistSlug', this.artistSlug);

                if (!data.get('fullName')) {
                    this.showToast('Full Name is required', 'error');
                    this.step = 1;
                    return;
                }

                if (!data.get('email')) {
                    this.showToast('Email is required', 'error');
                    this.step = 1;
                    return;
                }

                this.isLoading = true;

                try {
                    // The real file, not the /wp-json/ alias — that alias only exists if the
                    // host honours our .htaccess, and booking must not depend on that.
                    let res = await fetch('<?= url('/api/booking-submit.php') ?>', {
                        method: 'POST',
                        body: data
                    });

                    let result = await res.json();

                    if (result.status === 'error' || (result.entry && result.entry.sys && result.entry.sys.type === 'Error')) {
                        let errObj = result.status === 'error' ? result : result.entry;

                        let msg = 'Submission Failed: ' + (errObj.message || 'Validation error');
                        if (errObj.details && errObj.details.errors) {
                            msg += "\n\nPlease fix the following:";
                            errObj.details.errors.forEach(function (e) {
                                let issue = e.details || e.customMessage || 'Invalid Format';
                                msg += "\n- " + issue;
                            });
                        }

                        if (typeof errObj.message === 'string' && errObj.message.includes('{')) {
                            try {
                                let raw = JSON.parse(errObj.message.split('Contentful says: ')[1]);
                                if (raw.details && raw.details.errors) {
                                    msg = "Submission Failed:\n";
                                    raw.details.errors.forEach(function (e) {
                                        msg += "\n- " + (e.details || e.customMessage || 'Invalid Value');
                                    });
                                }
                            } catch (ex) { }
                        }

                        this.showToast(msg, 'error');
                    } else {
                        // Show thank you step
                        this.step = 5;
                        form.reset();
                        
                        // Auto-close after 3 seconds
                        setTimeout(() => {
                            if (!isInlineMode) {
                                this.open = false;
                            }
                            this.step = 1;
                        }, 3000);
                    }

                } catch (err) {
                    console.error(err);
                    this.showToast('Something went wrong', 'error');
                } finally {
                    this.isLoading = false;
                }
            },

            closeHandler() {
                // Reset form state
                this.step = 1;
                this.selectedStyles = [];
                this.somethingDifferent = false;
                this.selectedPositions = [];
                this.selectedGender = 'Male';
                this.bodyView = 'front';
                this.isImageView = false;

                // Reset the form
                const form = document.getElementById('wp-booking-form');
                if (form) {
                    form.reset();
                }

                if (isInlineMode) {
                    // For inline mode: scroll to top and reset
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    // Optionally redirect to home
                    // window.location.href = '/';
                } else {
                    // For modal mode: close the modal
                    this.open = false;
                }
            },

            resetForm() {
                this.step = 1;
                this.selectedStyles = [];
                this.somethingDifferent = false;
                this.selectedPositions = [];
                this.selectedGender = 'Male';
                this.bodyView = 'front';
                this.isImageView = false;
                const form = document.getElementById('wp-booking-form');
                if (form) {
                    form.reset();
                }
            }
        }
    }
</script>

<!-- Booking Modal Teleported -->


<div x-data="bookingForm()" 
     <?php if (!$is_inline): ?>
     @open-booking-modal.window="open = true" 
     x-cloak
     <?php endif; ?>>

    <!-- Modal Overlay -->
    <div class="pt-modal-overlay" :class="{ 'pt-modal-open': open }"
        <?php if (!$is_inline): ?>
        @click.self="closeHandler()"
        x-effect="open ? (document.body.classList.add('has-modal-open', 'modal-open'), document.body.style.overflow = 'hidden') : (document.body.classList.remove('has-modal-open', 'modal-open'), document.body.style.overflow = '')"
        <?php endif; ?>>

        <section class="pt-modal-container">
            <div class="pt-modal-inner">

                <!-- Right Side: Form Wizard -->
                <div class="pt-modal-right">
                    <!-- Close button -->
                    <button type="button" @click="closeHandler()" class="pt-close-btn" x-show="!isImageView">✕</button>
                    <!-- Toast UI -->
                    <div x-show="toast.show" x-transition
                        :class="toast.type === 'error' ? 'pt-toast pt-toast-error' : 'pt-toast pt-toast-success'"
                        x-text="toast.message"></div>


                    <form id="wp-booking-form" class="pt-modal-form" @submit.prevent="submitForm">
                        <!-- Hidden: body position selections submitted as CSV -->
                        <input type="hidden" name="bodyPositionImage" :value="selectedPositions.join(',')">
                        
                        <!-- ===============================
                                                 STEP 1/4: Tattoo Style
                                                 =============================== -->
                        <!-- Replaced Step 1 -->
                        <div x-show="step === 1">

                            <div x-ref="step1" class="pt-form-fields-step1">
                                <div class="pt-step-header">
                                    <h2 class="pt-step-title">Step 1/4</h2>
                                    <p class="pt-step-description">Tattoo Style Selection</p>
                                    <p class="pt-step-instruction">SELECT ALL THAT APPLY</p>
                                </div>

                                    <!-- 3x3 Grid -->
                                    <div class="pt-style-grid">
                                        <!-- Anime -->
                                        <label class="pt-style-card">
                                            <input type="checkbox" name="styles[]" value="Anime/Manga"
                                                x-model="selectedStyles">
                                            <img src="<?= base_url() ?>/assets/img/7.jpeg">
                                            <div class="pt-style-label">Anime/Manga</div>
                                        </label>
                                        <!-- Large Realism -->
                                        <label class="pt-style-card">
                                            <input type="checkbox" name="styles[]" value="Large/Full Sleeve Realism"
                                                x-model="selectedStyles">
                                            <img src="<?= base_url() ?>/assets/img/6.jpeg">
                                            <div class="pt-style-label">Large/Full Sleeve</div>
                                        </label>
                                        <!-- Micro Realism -->
                                        <label class="pt-style-card">
                                            <input type="checkbox" name="styles[]" value="Micro Realism"
                                                x-model="selectedStyles">
                                            <img src="<?= base_url() ?>/assets/img/9.jpeg">
                                            <div class="pt-style-label">Micro Realism</div>
                                        </label>
                                        <!-- Fine Line Script -->
                                        <label class="pt-style-card">
                                            <input type="checkbox" name="styles[]" value="Fine Line Script"
                                                x-model="selectedStyles">
                                            <img src="<?= base_url() ?>/assets/img/8.jpeg">
                                            <div class="pt-style-label">Fine Line Script</div>
                                        </label>
                                        <!-- Ornamental -->
                                        <label class="pt-style-card">
                                            <input type="checkbox" name="styles[]" value="Ornamental"
                                                x-model="selectedStyles">
                                            <img src="<?= base_url() ?>/assets/img/5.jpeg">
                                            <div class="pt-style-label">Ornamental</div>
                                        </label>
                                        <!-- Color Realism -->
                                        <label class="pt-style-card">
                                            <input type="checkbox" name="styles[]" value="Color Realism"
                                                x-model="selectedStyles">
                                            <img src="<?= base_url() ?>/assets/img/4.jpeg">
                                            <div class="pt-style-label">Color Realism</div>
                                        </label>
                                        <!-- Illustrative -->
                                        <label class="pt-style-card">
                                            <input type="checkbox" name="styles[]" value="Illustrative"
                                                x-model="selectedStyles">
                                            <img src="<?= base_url() ?>/assets/img/3.jpeg">
                                            <div class="pt-style-label">Illustrative</div>
                                        </label>
                                        <!-- Minimal/Fine Line -->
                                        <label class="pt-style-card">
                                            <input type="checkbox" name="styles[]" value="Minimal/Fine Line"
                                                x-model="selectedStyles">
                                            <img src="<?= base_url() ?>/assets/img/2.jpeg">
                                            <div class="pt-style-label">Minimal/Fine Line</div>
                                        </label>
                                        <!-- Floral -->
                                        <label class="pt-style-card">
                                            <input type="checkbox" name="styles[]" value="Floral"
                                                x-model="selectedStyles">
                                            <img src="<?= base_url() ?>/assets/img/1.jpeg">
                                            <div class="pt-style-label">Floral</div>
                                        </label>
                                    </div>

                                    <label class="pt-something-different">
                                        <input type="checkbox" name="somethingDifferent" value="true"
                                            x-model="somethingDifferent">
                                        <span>Something different (if none above apply)</span>
                                    </label>

                                <div class="pt-form-actions pt-form-actions-centered">
                                    <button type="button" @click="if(validateStep('step1')) step = 2"
                                        class="pt-btn pt-btn-primary pt-btn-wide">NEXT</button>
                                </div>
                            </div>

                        </div>

                        <!-- ===============================
                                                  STEP 4/4: Personal Info
                                                 =============================== -->
                        <div x-show="step === 4">
                            <div x-ref="step4" class="pt-form-fields">
                                <div class="pt-step-header">
                                    <h2 class="pt-step-title">Step 4/4</h2>
                                    <p class="pt-step-description">Personal Info</p>
									</div>

                                    <div class="pt-input-group mt-4">
                                        <div class="pt-floating-label-wrap">
                                            <span class="pt-floating-label">Full name*</span>
                                        </div>
                                        <div class="pt-input-wrap">
                                            <input type="text" name="fullName" required class="pt-input-element">
                                        </div>
                                    </div>
                                    <div class="pt-input-group mt-4">
                                        <div class="pt-floating-label-wrap">
                                            <span class="pt-floating-label">Phone Number*</span>
                                        </div>
                                        <div class="pt-input-wrap">
                                            <input type="tel" name="phoneNumber" required class="pt-input-element">
                                        </div>
                                    </div>
                                    <div class="pt-input-group mt-4">
                                        <div class="pt-floating-label-wrap">
                                            <span class="pt-floating-label">Email Address*</span>
                                        </div>
                                        <div class="pt-input-wrap">
                                            <input type="email" name="email" required class="pt-input-element">
                                        </div>
                                    </div>
                                    <div class="pt-input-group mt-4">
                                        <div class="pt-floating-label-wrap">
                                            <span class="pt-floating-label">Instagram Handle</span>
                                        </div>
                                        <div class="pt-input-wrap">
                                            <input type="text" name="instagram" placeholder="@username" class="pt-input-element">
                                        </div>
                                    </div>

                                    <div class="pt-radio-row mt-4">
                                        <div class="pt-radio-label-wrap"><label class="pt-radio-main-label">Age*</label>
                                        </div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="age" value="under18" class="pt-radio-hidden"
                                                    required>
                                                <span class="pt-radio-button pt-rounded-left">Under
                                                    18</span>
                                            </label>
                                        </div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="age" value="over18" class="pt-radio-hidden">
                                                <span class="pt-radio-button pt-rounded-right">Over
                                                    18</span>
                                            </label>
                                        </div>
                                    </div>

                                                                    <div class="pt-form-actions">
                                    <button type="button" @click="step = 3"
                                        class="pt-btn pt-btn-secondary">BACK</button>
                                    <button type="submit" @click="if(!validateStep('step4')) $event.preventDefault()"
                                        class="pt-btn pt-btn-primary pt-btn-black"
                                        :disabled="isLoading">
                                        <span x-show="!isLoading">SEND REQUEST</span>
                                        <span x-show="isLoading" x-cloak>Submitting...</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- ===============================
                                                 STEP 5: Thank You Message
                                                 =============================== -->
                        <div x-show="step === 5">
                            <div class="pt-form-fields pt-thank-you-step">
                                <div class="pt-thank-you-content">
                                    <div class="pt-thank-you-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="pt-check-icon">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                    </div>
                                    <h2 class="pt-thank-you-title">Thank You!</h2>
                                    <p class="pt-thank-you-message">Your booking request has been submitted successfully.</p>
                                    <p class="pt-thank-you-submessage">We'll get back to you shortly to confirm your appointment.</p>
                                </div>
                            </div>
                        </div>

                        <!-- ===============================
                                                 STEP 2/4: Where do you want it?
                                                 =============================== -->
                        <div x-show="step === 2">
                            <div x-ref="step2" class="pt-form-fields">
                                <div class="pt-step-header">
                                    <h2 class="pt-step-title">Step 2/4</h2>
                                    <p class="pt-step-description">Where do you want it?</p>
                                </div>

                                    <!-- Interactive Body Map -->
                                    <div x-show="selectedGender" class="pt-body-map-section">
                                        <p class="pt-body-map-label">Body Position *</p>

                                        <div class="pt-body-view-selector">
                                            <div @click="bodyView = 'front'; isImageView = true"
                                                class="pt-body-view-option"
                                                :class="{ 'pt-active-view': bodyView === 'front' }">
                                                <img :src="selectedGender === 'Male' ? '<?= url('/assets/img/m-modela.png') ?>' : '<?= url('/assets/img/f-modela.png') ?>'">
                                                <span class="pt-body-view-label">(Front)</span>
                                            </div>
                                            <div @click="bodyView = 'back'; isImageView = true"
                                                class="pt-body-view-option"
                                                :class="{ 'pt-active-view': bodyView === 'back' }">
                                                <img :src="selectedGender === 'Male' ? '<?= url('/assets/img/m-modelb.png') ?>' : '<?= url('/assets/img/f-modelb.png') ?>'">
                                                <span class="pt-body-view-label">(Back)</span>
                                            </div>
                                        </div>

                                        <!-- FULLSCREEN BODY MAP OVERLAY -->
                                        <div x-show="isImageView" x-cloak class="pt-body-overlay">
                                            <!-- Top Bar with Title and X -->
                                            <div class="pt-body-overlay-header">
                                                <h3 class="pt-body-overlay-title">Select Body Area(s)</h3>
                                                <button type="button" @click="isImageView = false" class="pt-body-overlay-x" aria-label="Close">✕</button>
                                            </div>
                                            <!-- View Toggle Buttons Grid -->
                                            <div class="pt-body-overlay-bar">
                                                <div class="pt-body-overlay-grid">
                                                    <button type="button" @click="bodyView = 'front'"
                                                        class="pt-body-overlay-btn"
                                                        :class="{ 'pt-active-btn': bodyView === 'front' }">
                                                        Front
                                                    </button>
                                                    <button type="button" @click="bodyView = 'back'"
                                                        class="pt-body-overlay-btn"
                                                        :class="{ 'pt-active-btn': bodyView === 'back' }">
                                                        Back
                                                    </button>
                                                    <button type="button" @click="selectedGender = 'Male'"
                                                        class="pt-body-overlay-btn"
                                                        :class="{ 'pt-active-btn': selectedGender === 'Male' }">
                                                        Male
                                                    </button>
                                                    <button type="button" @click="selectedGender = 'Female'"
                                                        class="pt-body-overlay-btn"
                                                        :class="{ 'pt-active-btn': selectedGender === 'Female' }">
                                                        Female
                                                    </button>
                                                </div>
                                                <div class="pt-body-overlay-status"
                                                    x-text="selectedPositions.length > 0 ? 'Selected: ' + selectedPositions.join(', ') : 'Tap body parts to select'">
                                                </div>
                                            </div>
                                            <div class="pt-svg-wrapper">
                                                <template x-if="selectedGender === 'Male' && bodyView === 'front'">
                                                    <svg version="1.1" xmlns="http://www.w3.org/2000/svg"
                                                        viewBox="0 0 800 1360" class="pt-body-map-svg">
                                                        <image overflow="visible"
                                                            href="<?= base_url() ?>/assets/img/m-modela.png" />
                                                        <path @click="togglePosition('head')" id="mfb_1"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('head') }"
                                                            class="head pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M456.334,107.667c-1.001,4.667-6.417,27.583-5.709,32.708c0.25,3.375-2.125,13-4.75,18.625c-9.208,14.333-24.041,23-45.708,23C378.5,182,359,162.667,356,158.667c-2.167-6.334-2.666-13.667-3.333-18.834c0-10-4.627-25.305-6.667-33c0.333-3.834-0.333-11.5-0.667-16.167s0.585-19.872,2.5-28.167c3-13,22.333-44.5,53.167-44.5c19,0,53.668,19,55.334,51C458,101,457.001,100.334,456.334,107.667z" />
                                                        <path @click="togglePosition('neck')" id="mfb_2"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('neck') }"
                                                            class="neck pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M345.667,243.167c15.667-0.833,41.167-2.166,45.333,3.667c4.167,5.833,15.834,6,19.667,0c3.833-6,38.028-6.245,50.833-4.333c4.95,0.739,9.833,0.81,14.438,0.363c10.976-1.066,20.373-5.078,25.342-10.017c-8.889,0.081-18.524-5.195-31.03-10.721C454.125,215,445.625,206.25,445,203.5s0.125-34.5,0.875-44.5c-9.208,14.333-24.041,23-45.708,23C378.5,182,359,162.667,356,158.667c2.167,6.333,1.5,29.833,0.75,45.333c-8.5,15.25-40,24-48,27.5c2.042,1.655,10.695,6.598,20.857,9.508C334.793,242.493,340.373,243.448,345.667,243.167z" />
                                                        <path @click="togglePosition('chest')" id="mfb_3"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('chest') }"
                                                            class="chest pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M524.5,294c-2.018-20.749-37.75-48.25-48.562-51.137c-4.605,0.447-9.488,0.376-14.438-0.363c-12.805-1.911-47-1.667-50.833,4.333c-3.833,6-15.5,5.833-19.667,0c-4.167-5.833-29.667-4.5-45.333-3.667c-5.294,0.281-10.873-0.674-16.059-2.159c-8.004,3.48-46.033,26.426-52.127,58.308c-0.46,2.402-0.744,4.852-0.814,7.351c-1,35.667,0.003,72.11-0.165,85.722c0.383-0.096,9.665,25.111,12.165,30.778c2.5,5.667,5.083,17.833,8.583,24.583C305.5,455.5,344,473,370.5,466s36.5-6.244,65,0.128c28.5,6.372,52.668-2.794,73.084-27.211c1.25-3.25,4.75-11.75,5.333-15s2.667-6.999,4.084-9.749c1.417-2.75,7.455-21.675,8.005-21.176C526.678,379.65,525.667,306.001,524.5,294z" />
                                                        <path @click="togglePosition('abdomen')" id="mfb_4"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('abdomen') }"
                                                            class="abdomen pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M435.5,466.128C407,459.756,397,459,370.5,466s-65-10.5-73.25-18.25c3.5,6.75,2,12,3.75,17.75s5,21.334,0.5,41.501c-4.5,20.167-1.667,35.666-0.5,40.166c0.785,3.029,2.326,5.001,1.419,8.814C314,567.5,332.834,590.5,402.917,590.5s86.417-20.498,98.75-33.499c-1.666-4.5-0.501-12,2.499-21.167s-3.499-44.667-3.833-52.833c-0.334-8.166,2.501-21.5,2.751-27.584c0.25-6.084,4.25-13.25,5.5-16.5C488.168,463.334,464,472.5,435.5,466.128z" />
                                                        <path @click="togglePosition('pelvis')" id="mfb_5"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('pelvis') }"
                                                            class="pelvis pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M501.667,557.001C489.334,570.002,473,590.5,402.917,590.5s-88.917-23-100.498-34.52c-0.44,1.852-1.458,4.137-3.419,7.188c-2.708,4.214-5.009,15.491-6.673,27.332c10.34,9.027,56.211,47.94,84.084,82.636c7.636,9.505,13.921,18.693,17.755,26.864c1-2.167,2.75-2.833,6.833-3.167c4.083-0.334,5.75,0.834,6.917,1.584c3.8-7.69,10.229-16.519,18.101-25.734c28.214-33.03,74.964-71.046,85.649-79.515C510.667,579.502,503.333,561.501,501.667,557.001z" />
                                                        <path @click="togglePosition('shoulder-rt')" id="mfb_6"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('shoulder-rt') }"
                                                            class="shoulder-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M277.48,299.316c6.094-31.882,44.122-54.828,52.127-58.308c-10.162-2.91-18.816-7.852-20.857-9.508c-8,3.5-15.5,2-26.75,4.25S240.5,249,228.5,273.5s-9.5,57-9.25,65.75c0.034,1.202,0.012,2.258-0.058,3.222C232.058,327.083,262.9,323.345,277.48,299.316z" />
                                                        <path @click="togglePosition('shoulder-lt')" id="mfb_7"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('shoulder-lt') }"
                                                            class="shoulder-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M524.5,294c13.5,30.001,46.022,30.211,58.595,48.44c-0.768-3.438-1.004-7.947-0.345-14.44c1.931-19.007-4.875-52.125-17.875-68.5s-53.125-26.75-63.595-26.654c-4.969,4.939-14.366,8.951-25.342,10.017C486.75,245.75,522.482,273.251,524.5,294z" />
                                                        <path @click="togglePosition('arm-rt')" id="mfb_8"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('arm-rt') }"
                                                            class="arm-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M276.667,306.667c0.07-2.499,0.354-4.949,0.814-7.351c-14.58,24.029-45.423,27.768-58.288,43.156c-0.437,6.049-2.914,8.093-7.442,14.778C206.5,365,196.5,396.5,193,408.5c-0.507,1.738-0.896,3.229-1.221,4.551c-1.413,17.735,10.718,25.876,24.421,31.618c11.394,4.774,24.501,8.306,33.45,1.543c0.711-1.544,1.634-3.368,2.85-5.712c3.5-6.75,23.363-47.953,24.001-48.111C276.669,378.777,275.667,342.334,276.667,306.667z" />
                                                        <path @click="togglePosition('arm-lt')" id="mfb_9"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('arm-lt') }"
                                                            class="arm-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M587.573,444.669c14.284-5.985,25.869-14.57,23.177-33.919c-1.625-11.25-17.875-51.25-22-57.25c-2.265-3.294-4.53-6.027-5.655-11.06C570.522,324.211,538,324.001,524.5,294c1.167,12.001,2.178,85.65,1.506,98.992c0.108,0.098,20.827,42.675,23.494,48.175C558.012,454.281,574.009,450.353,587.573,444.669z" />
                                                        <path @click="togglePosition('elbow-rt')" id="mfb_10"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('elbow-rt') }"
                                                            class="elbow-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M216.2,444.669c-13.704-5.742-25.834-13.883-24.421-31.618c-1.917,7.803-1.51,9.506-8.779,18.699c-5.907,7.47-15.794,29.063-22.538,48.927c15.882-28.244,68.495,4.695,75.547,19.871c6.154-16.332,11.13-43.69,11.49-47.172c0.245-2.366,0.814-4.26,2.15-7.163C240.702,452.975,227.594,449.443,216.2,444.669z" />
                                                        <path @click="togglePosition('elbow-lt')" id="mfb_11"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('elbow-lt') }"
                                                            class="elbow-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M644,484.25c-2.028-7.858-4.954-16.439-9.03-24.074c-4.97-9.31-16.414-30.066-17.72-32.176c-3.25-5.25-5.336-9.194-6.5-17.25c2.692,19.349-8.893,27.934-23.177,33.919c-13.564,5.684-29.562,9.612-38.073-3.502c2.667,5.5,7,11.333,7,17.333c0,1.363,1.692,13.781,4.385,25.353c2.187,9.397,5.372,18.235,6.115,20.147C565.5,491,629.5,447,644,484.25z" />
                                                        <path @click="togglePosition('forearm-rt')" id="mfb_12"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('forearm-rt') }"
                                                            class="forearm-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M160.462,480.677c-2.96,8.722-5.318,17.111-6.462,23.823c-2.028,11.896-8.779,39.212-16.707,62.487c-1.735,5.094-3.563,9.992-5.337,14.495c1.722,9.015,32.508,23.476,42.632,18.606c1.457-2.714,2.764-5.01,3.745-6.587c4.667-7.5,11.917-19.251,24.917-35.251s25.5-39.75,32-55.75c0.255-0.629,0.508-1.285,0.76-1.953C228.957,485.372,176.345,452.433,160.462,480.677z" />
                                                        <path @click="togglePosition('forearm-lt')" id="mfb_13"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('forearm-lt') }"
                                                            class="forearm-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M670.833,580.06c-2.89-7.643-5.898-16.096-8.083-21.56c-4-10-12.75-51-18.75-74.25C629.5,447,565.5,491,567,504c7,18,35.75,60.25,40.375,65.875s16.49,23.007,19.5,28.25C633.414,608.279,672.667,589.667,670.833,580.06z" />
                                                        <path @click="togglePosition('wrist-rt')" id="mfb_14"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('wrist-rt') }"
                                                            class="wrist-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M131.956,581.482c-5.112,12.975-9.775,22.651-10.456,24.143c-0.886,1.939-1.456,3.337-2.977,4.62c9.057,0.416,28.988,8.686,43.015,19.44c2.127-7.809,8.37-20.88,13.05-29.598C164.464,604.958,133.678,590.497,131.956,581.482z" />
                                                        <path @click="togglePosition('wrist-lt')" id="mfb_15"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('wrist-lt') }"
                                                            class="wrist-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M686.75,610.25c-8.5-4-5.75-8.25-9.5-15c-1.7-3.061-4.019-8.847-6.417-15.19c1.834,9.607-37.419,28.219-43.958,18.065c1.544,2.69,5.188,10.481,8.506,17.668c3.15,6.824,6.007,13.104,6.494,13.957C656.75,617.834,678.333,609.666,686.75,610.25z" />
                                                        <path @click="togglePosition('hand-rt')" id="mfb_16"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('hand-rt') }"
                                                            class="hand-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M160.833,633.167c0.096-0.975,0.344-2.156,0.705-3.482c-14.027-10.755-33.958-19.024-43.015-19.44c-1.911,1.612-5.326,3.042-12.773,5.13c-1.854,0.519-3.833,1.291-5.874,2.231c-12.688,5.84-27.892,18.435-31.876,21.019c-4.625,3-7.75,8.375-11.875,10.5s-4.125,8.625,0,10.5s9.625,0.125,13-1.5s9.042-8.457,15.5-10.5c3.788-1.198,7.625-1.5,7.625,0.125s-8.5,22.375-9.125,25.5s-3.875,13.875-5.875,21.125s-5.5,21.25-6.75,29.25s0.875,11.75,5.125,12.625s7.875-7.625,8.646-10.625c0.771-3,2.854-12.75,3.979-15.5s6.625-18.75,8-22s2.375-8.625,4.375-7.75s-0.375,5.875-1.75,9.75S91.75,714.875,91,718.75s-5,19.75-5.25,22.5s-1.875,8.75,2.75,10.5s7.75-1.875,9.5-5.625s5.375-17.625,7.375-26.125s5.75-19.5,7.125-24s2.125-8,3.875-7.875s1.5,2.5,0.75,4.75S111,713.5,110,718.5s-4.25,16.125-5.375,20.375s-1.75,9.25,2.5,10.75s6.875-1.5,8.75-4.75s7.875-21.5,9.369-27.125c1.494-5.625,4.756-18.5,6.131-22.375s2.5-5.625,3.625-5.5s0.25,2.625-1.125,7s-5.375,18.5-7.125,25s-2.25,9.625,0,12s7.083-0.541,8.25-2.541s3-11,5.667-16.333c1.676-3.352,3.669-11.246,6.53-19.381c1.691-4.808,4.336-9.699,5.636-13.786c0.352-1.106,0.67-2.172,0.973-3.219c2.707-9.367,3.628-16.586,6.027-25.281C162.5,643.667,160,641.667,160.833,633.167z" />
                                                        <path @click="togglePosition('hand-lt')" id="mfb_17"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('hand-lt') }"
                                                            class="hand-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M740.25,640.25c-2.75-3.75-17.5-11.5-21.75-14.5c-2.125-1.5-7.938-4.375-14.281-7.375c-6.344-3-13.219-6.125-17.469-8.125c-8.417-0.584-30,7.584-44.875,19.5c1,1.75-0.875,7.125,0.125,16.25s4.125,23.25,6.375,32.125s7,18.375,8.5,22.875s9.403,29.364,12.625,32c2.75,2.25,7.5,0.75,8.25-2.75s-1.625-10.875-2.5-14.125s-5.625-19.25-6.5-21.75s-2-5.125-0.25-5.125s2.125,2.75,3.25,5.625s5.875,19.5,6.875,24.125s4.5,17,6.25,21.75s5,10,9,9.75s4.875-4.75,5.125-8.375s-5.875-23.5-6.375-27.625s-5.375-19.25-6.125-21.25s-1.375-5,0.625-5.125s2.875,5.625,3.75,8.625s9.75,31.875,10.25,35.5s2.625,14.5,6,17.75c2.744,2.643,5.625,3.875,8.625,0.875s2.25-10,0.875-15.25s-4.625-21.125-5.5-25s-6.375-20.875-7.25-24s-2.125-5.375-1.125-5.75s2.25,1.125,3.5,5.25s6.625,20.5,8.375,25.5s1.5,11.625,4.125,17.375s7,7.625,10.625,7.125s4.277-7.391,4.375-10.125c0.098-2.734-4.75-20.5-6.25-27.375s-5.25-16.625-6.5-23s-7.375-23.375-8.625-26s-0.625-4.75,2.5-3.875s9.25,2.625,13,7.625s10.875,6.75,13.375,7s8.5,0.375,9.25-6.375S743,644,740.25,640.25z" />
                                                        <path @click="togglePosition('thigh-rt')" id="mfb_18"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('thigh-rt') }"
                                                            class="thigh-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M292.327,590.5c-2.021,14.389-3.102,29.611-2.827,34c0.5,8-6.5,46-11.5,70c-3.981,19.107-12.131,56.915-14.376,92.477c-0.575,9.106,0.172,18.064,0.376,26.523c0.845,35.062,9.541,55.489,16.139,69.427c35.654,13.2,53.799,56.767,88.484,34.358c2.478-11.204,8.03-39.965,9.627-52.285c1.75-13.5,10.083-66.333,11.815-88.167c1.732-21.834,1.269-38.833,0.435-43.166s-0.167-12.667-0.417-21.334s3.083-10.166,4.083-12.333c-3.835-8.171-10.12-17.359-17.755-26.864C348.538,638.44,302.667,599.527,292.327,590.5z" />
                                                        <path @click="togglePosition('thigh-lt')" id="mfb_19"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('thigh-lt') }"
                                                            class="thigh-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M426.018,672.683c-7.872,9.216-14.301,18.044-18.101,25.734c1.167,0.75,3.083,5.083,4.333,8.083s1,20.75-0.25,31.5s1.5,59.75,3.75,71s8.417,55.334,10.084,67.001c1.667,11.667,5.166,31.5,7.166,39.833c36.334,25.833,52.478-20.023,89.334-33.168c5.667-10,13.999-27.333,15.999-52.333c0.874-10.926,1.602-27.168,0.824-43.078c-1.002-20.493-3.844-40.436-5.157-47.754c-2.333-13-14.834-82.834-17-92.667s-4.333-40-5.333-53.666C500.981,601.637,454.231,639.652,426.018,672.683z" />
                                                        <path @click="togglePosition('knee-rt')" id="mfb_20"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('knee-rt') }"
                                                            class="knee-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M280.139,882.927c1.212,2.56,2.353,4.901,3.361,7.073c6.5,14,6,37.5,6.5,61c0.078,3.657,0.262,7.679,0.348,11.921c10.591,44.449,51.024,21.223,68.904,3.938c0.325-1.35,0.929-2.658,1.373-3.483c0.875-1.625,2.125-10.625,3.375-16.625s2-18.5,4-26.75c0.175-0.721,0.386-1.643,0.623-2.715C333.938,939.693,315.793,896.127,280.139,882.927z" />
                                                        <path @click="togglePosition('knee-lt')" id="mfb_21"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('knee-lt') }"
                                                            class="knee-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M433,915.834c2,8.333,4.333,14.167,4.333,24s4,22.167,5.167,25c17.417,18.167,61,46.833,69.25-8.834c0-11.5,3.25-39.334,3.584-50.334c0.334-11,1.333-13,7-23C485.478,895.81,469.334,941.667,433,915.834z" />
                                                        <path @click="togglePosition('leg-rt')" id="mfb_22"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('leg-rt') }"
                                                            class="leg-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M290.348,962.921c0.085,4.202,0.072,8.622-0.239,13.122c-1.393,20.15-4.799,41.913-4.109,52.957c1,16,4.5,62,7.5,83s6.875,83,7.125,87.5c0.06,1.082,0.008,2.26-0.107,3.478c6.992-11.484,36.463-9.869,44.754-6.101c-1.079-3.858-2.297-10.522-2.439-15.043c-0.167-5.333,7.5-47.167,8.333-58.333c0.833-11.166,3.667-29.5,4.333-33.333s5.75-17.168,9.5-25.918s3.5-20,2.5-27.25s-3.75-45.75-4.5-51.375s-2.25-13.125-3.5-15.125c-0.615-0.984-0.563-2.333-0.248-3.642C341.372,984.144,300.939,1007.37,290.348,962.921z" />
                                                        <path @click="togglePosition('leg-lt')" id="mfb_23"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('leg-lt') }"
                                                            class="leg-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M442.5,964.834c1.167,2.833-1.25,16.416-4.25,33.916s-4.083,48.751-3.083,56.751s9.667,28.833,11.833,35s0.667,8.833,2,20.833s7.167,47.334,9,59s1.5,21-0.667,27.167C464,1193,500,1190.5,503.5,1206c-0.75-4.25-1.75-10-1-22.25s5-60.25,8.25-87.75s6.75-82,4.5-96.5s-3.5-32-3.5-43.5C503.5,1011.667,459.917,983.001,442.5,964.834z" />
                                                        <path @click="togglePosition('ankle-rt')" id="mfb_24"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('ankle-rt') }"
                                                            class="ankle-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M300.518,1202.978c-0.363,3.847-1.388,8.108-1.768,11.147c-0.5,4,2.125,8.625,1.375,15.875c-0.034,0.332-0.091,0.67-0.146,1.008c12.665-4.423,40.242,8.668,48.998,21.075c1.177-7.814,1.064-15.23-0.477-19.082c-1.667-4.166-2.167-7.167-0.833-12.5s-0.667-18.667-1.833-21.834c-0.178-0.482-0.368-1.097-0.561-1.79C336.981,1193.108,307.51,1191.493,300.518,1202.978z" />
                                                        <path @click="togglePosition('ankle-lt')" id="mfb_25"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('ankle-lt') }"
                                                            class="ankle-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M457.333,1197.501c-2.167,6.167-3.166,21-2.666,22.667s0.833,9.333-1,13.499c-1.833,4.166-1.667,13.334-0.667,21.5c6-13.583,37-29.917,50-23.667c-2-5.5-2.25-5.75-1-9.25s2.25-12,1.5-16.25C500,1190.5,464,1193,457.333,1197.501z" />
                                                        <path @click="togglePosition('foot-rt')" id="mfb_26"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('foot-rt') }"
                                                            class="foot-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M299.979,1231.008c-1.15,7.047-6.68,15.393-10.854,23.742c-4.375,8.75-13,19.375-21,28.25c-2.286,2.536-4.111,5.777-5.548,9.185c-3.593,8.519-4.755,18.083-4.577,20.315c0.25,3.125,3.125,5.875,6.125,5.5c0,1.125,1,2.875,4.25,2.5c0.25,2,0,6.25,8.25,5c4,4.875,7.875,4.625,10.75,1.75c5.292,6.314,10.383,6.492,15.75,5.809c4.375-0.558,11.125-7.809,12.25-10.559s2.25-3.875,5.875-6.75c1.972-1.563,3.795-4.086,5.156-8.824c0.683-2.376,1.247-5.519,1.657-8.232c0.275-1.824,0.481-3.456,0.604-4.525c0.667-5.833,0.667-10.834,4.5-21.334c8.667-3.667,14-10.333,15.5-18.833c0.113-0.642,0.215-1.28,0.311-1.918C340.221,1239.676,312.645,1226.585,299.979,1231.008z" />
                                                        <path @click="togglePosition('foot-lt')" id="mfb_27"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('foot-lt') }"
                                                            class="foot-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M541.166,1292.167c-1.167-4.167-9.666-14.833-16.333-21.833s-7.833-11.333-12.5-18.667C507.666,1244.333,505,1237,503,1231.5c-13-6.25-44,10.084-50,23.667c1,8.166,12,15,15,16.5s3,4.167,3.833,7c0.833,2.833,2.834,10.667,3.834,21s6.25,15.749,8.666,17.666c2.416,1.917,2.834,3,3.667,4.667s3.417,6.083,11.167,9.75s14.999-1.167,16.749-4.75c4.5,4.5,11.084,0.416,12.25-2.084c4.916,1.416,7.834-3.25,7.917-5.166c1.583,0.334,3.584-1.082,4.25-2.582c0.833,0.334,2.5,0.666,5-3.334S542.333,1296.334,541.166,1292.167z" />
                                                    </svg>
                                                </template>
                                                <template x-if="selectedGender === 'Male' && bodyView === 'back'">
                                                    <svg version="1.1" xmlns="http://www.w3.org/2000/svg"
                                                        viewBox="0 0 800 1360" class="pt-body-map-svg">
                                                        <image overflow="visible" width="800" height="1360"
                                                            href="<?= base_url() ?>/assets/img/m-modelb.png" />
                                                        <path @click="togglePosition('head-back')" id="mfb_28"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('head-back') }"
                                                            class="head-back pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M450.806,154.076c3.058-18.988,9.442-66.107,10.527-83.743C462.666,48.667,432.333,15,400,15c-27.334,0-58.5,32-58,52.667c0.19,7.875,2,33,2.333,36.333c0.239,2.389,4.332,32.016,7.459,49.645C362,174.667,440.611,174.486,450.806,154.076z" />
                                                        <path @click="togglePosition('neck-back')" id="mfb_29"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('neck-back') }"
                                                            class="neck-back pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M497.833,226c-28-9.5-48.999-27.333-49.999-29.5s0.166-30.667,1.5-34.5c0.248-0.713,0.773-3.584,1.472-7.924c-10.194,20.41-88.806,20.59-99.013-0.432c1.235,6.962,2.32,12.053,2.957,12.855c1.555,1.958,2.93,28.364,0.5,31.5c-7.805,10.073-31.475,20.792-49.208,27.5C327.75,219.5,479.908,222.22,497.833,226z" />
                                                        <path @click="togglePosition('back')" id="mfb_30"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('back') }"
                                                            class="back pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M539,351c2.836-16.7,6.265-36.969,4.098-48.71c-0.126-0.68-0.267-1.336-0.431-1.956c-3-11.333-7.667-52-44.834-74.333c-17.925-3.78-170.083-6.5-191.792-0.5c-39.458,21.5-44.542,68.75-45.542,74.5s0.5,26.25,2.25,36.75s8.25,29.583,4.625,66.375c1.125,0,1.5,3.5,1.875,6.125s4.25,16.75,9.25,23s9.25,25,13.25,32.5c4.468,5.507,41.373,10.639,83.746,11.485c9.657,0.193,19.599-1.733,29.504-1.776c9.978-0.044,19.919,1.793,29.499,1.512c39.579-1.163,72.98-6.345,77.196-11.47c2.613-5.708,6.414-14.637,7.473-18.167c1.5-5,2.666-9.167,4.833-12.667s7.833-18.083,8.666-21.083s2.167-9.417,3.334-9.5C535,387.667,536,368.667,539,351z" />
                                                        <path @click="togglePosition('loin')" id="mfb_31"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('loin') }"
                                                            class="loin pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M434.499,475.97c-9.58,0.281-19.521-1.556-29.499-1.512c-9.906,0.043-19.847,1.969-29.504,1.776c-42.373-0.846-79.277-5.978-83.746-11.485c4,7.5,6.5,19,8.5,37.75s-2.25,32-3.25,37.75s-0.227,23.88,1.25,28c1.412,3.939,3.607,9.041-0.422,15.812c6.278-9.18,30.556-16.657,56.643-16.657c29.53,0,31.03,10.279,51.53,10.279c19,0,26-10.042,51.526-10.166c25.239-0.123,43.853,7.19,48.38,16.593c-0.532-1.279-0.915-2.17-1.072-2.61c-0.834-2.333-1.166-6.167-0.333-8.167s2.667-12.833,2.833-19s-3.667-30-4.667-34.833s1.667-28.5,2.334-33.333s3-14.667,4.333-16.833c0.392-0.637,1.273-2.456,2.361-4.833C507.479,469.625,474.078,474.807,434.499,475.97z" />
                                                        <path @click="togglePosition('buttocks')" id="mfb_32"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('buttocks') }"
                                                            class="buttocks pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M457.526,567.518C432,567.642,425,577.684,406,577.684c-20.5,0-22-10.279-51.53-10.279c-26.087,0-50.365,7.477-56.643,16.657c-0.185,0.311-0.366,0.62-0.578,0.938c-6,9-12,51.75-11.5,64s-2.5,24-4,32.5c0,19,7.324,25.063,15.316,37.142C317.76,749.914,355.235,772.904,389.5,739c2.75-2.875,6.75-8.875,7.75-11.625s2-3.25,4.375-3.25s3.75,1.125,4.25,2.875s3.792,8.5,7.292,11.334c37.774,39.903,74.878,12.96,94.414-18.404c8.533-13.701,14.134-14.93,14.134-38.43c-1.558-8.437-3.389-18.087-4.048-21.667c-1.167-6.333-0.5-24.333-2.666-42.667c-1.622-13.732-6.051-25.594-8.521-31.664c-0.206-0.505-0.397-0.97-0.573-1.393C501.379,574.708,482.766,567.395,457.526,567.518z" />
                                                        <path @click="togglePosition('shoulder-back-rt')" id="mfb_33"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('shoulder-back-rt') }"
                                                            class="shoulder-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M542.667,300.333c0.164,0.62,0.305,1.276,0.431,1.956c16.05,17.076,38.94,31.042,53.412,43.878c-0.086-0.138-0.175-0.282-0.26-0.417C596.5,325.5,601,295,584,267.25S525.833,235.5,497.833,226C535,248.333,539.667,289,542.667,300.333z" />
                                                        <path @click="togglePosition('shoulder-back-lt')" id="mfb_34"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('shoulder-back-lt') }"
                                                            class="shoulder-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M260.5,300c1-5.75,6.083-52.999,45.542-74.5c-8.126,3.074-15.006,5.307-18.542,6.25c-8.263,2.203-41.894,9.408-53.5,19.5c-17.25,15-26,35-27.5,62.75c-0.721,13.331,0,25.833,0,34.5C216.333,324.25,240.667,322.333,260.5,300z" />
                                                        <path @click="togglePosition('arm-back-rt')" id="mfb_35"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('arm-back-rt') }"
                                                            class="arm-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M598.107,466.68c14.466-5.319,29.127-11.117,27.667-40.179c-2.005-7.583-4.833-13.009-8.024-28.751c-3.706-18.282-14.002-39.975-21.24-51.583c-14.472-12.836-37.362-26.802-53.412-43.878c2.167,11.742-1.262,32.011-4.098,48.71c-3,17.667-4,36.667-2.999,52.083C537.168,403,538.75,406,540,408.75c1.086,2.39,15.768,34.99,21.069,46.274C570.186,468.092,582.849,472.29,598.107,466.68z" />
                                                        <path @click="togglePosition('arm-back-lt')" id="mfb_36"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('arm-back-lt') }"
                                                            class="arm-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M262.75,336.75c-1.75-10.5-3.25-31-2.25-36.75c-19.833,22.333-44.167,24.25-54,48.5c-6.833,10.667-18.25,33.75-20,44s-4.5,20-7.25,27.75c-3.98,34.526,10.693,40.75,26.143,46.43c16.538,6.08,29.232,0.639,38.288-15.131c1.1-2.171,2.2-4.311,3.152-6.215c3.5-7,16.417-34.458,17.292-37.333s2.125-4.875,3.25-4.875C271,366.333,264.5,347.25,262.75,336.75z" />
                                                        <path @click="togglePosition('elbow-back-rt')" id="mfb_37"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('elbow-back-rt') }"
                                                            class="elbow-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M606.824,502.292c39.135-10.364,46.681,1.813,50.268,8.767c-0.215-1.377-0.413-2.655-0.592-3.809c-2.75-17.75-17.75-47-19.5-49.75s-8.25-16.5-10.25-26.75c-0.298-1.528-0.625-2.92-0.976-4.249c1.46,29.062-13.201,34.86-27.667,40.179c-15.259,5.61-27.922,1.412-37.038-11.656c0.798,1.699,1.386,2.92,1.681,3.476c2.25,4.25,2.25,4.75,2.177,7.75s2.823,14.25,4.073,19.5c1.179,4.95,0.139,15.905,7.558,38.93C579.114,512.447,597.768,504.69,606.824,502.292z" />
                                                        <path @click="togglePosition('elbow-back-lt')" id="mfb_38"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('elbow-back-lt') }"
                                                            class="elbow-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M205.393,466.68c-15.45-5.68-30.124-11.904-26.143-46.43c-2.75,7.75-1.75,15.25-6.5,23.5s-0.75,6.5-9.75,20c-4.221,6.332-8.992,20.141-13.178,35.472c-1.258,4.606-2.463,9.351-3.584,14.07c3.399-5.935,6.601-22.609,50.438-11c10.714,2.837,31.865,11.173,26.897,27.549c2.671-7.794,4.745-15.229,6.308-21.617c2.547-10.41,3.739-18.036,3.953-19.891c0.5-4.333,0.833-7.333,1.5-9.333s2.167-9.833,2.333-13.167c0.122-2.427,3.069-8.474,6.014-14.285C234.625,467.319,221.931,472.76,205.393,466.68z" />
                                                        <path @click="togglePosition('forearm-back-rt')" id="mfb_39"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('forearm-back-rt') }"
                                                            class="forearm-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M658.191,619.035c8.857-3.745,15.074-6.784,16.994-10.783c-1.959-5.819-4.01-12.795-5.436-20.252c-3.039-15.895-9.573-57.137-12.658-76.941c-3.587-6.955-11.133-19.131-50.268-8.767c-9.057,2.398-27.71,10.155-30.267,22.388c0.45,1.397,0.928,2.833,1.442,4.32c9,26,30,55.25,45.5,79.5c2.965,4.638,5.481,8.858,7.626,12.689C637.134,623.104,649.446,622.732,658.191,619.035z" />
                                                        <path @click="togglePosition('forearm-back-lt')" id="mfb_40"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('forearm-back-lt') }"
                                                            class="forearm-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M196.676,502.292c-43.837-11.609-47.038,5.065-50.438,11c-3.104,13.064-5.568,25.943-6.738,35.208c-2.207,17.467-8.379,42.596-11.756,56.062c-0.875,6.021,6.182,9.66,17.564,14.473c11.004,4.653,23.67,4.044,26.295,0.232c10.117-17.065,26.772-37.525,39.896-61.517c4.95-9.049,8.926-18.728,12.073-27.909C228.541,513.465,207.39,505.129,196.676,502.292z" />
                                                        <path @click="togglePosition('wrist-back-rt')" id="mfb_41"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('wrist-back-rt') }"
                                                            class="wrist-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M686,635.75c-3.5-0.5-4-8.25-5.25-12.25c-0.701-2.246-3.058-7.8-5.564-15.248c-1.92,3.999-8.137,7.038-16.994,10.783c-8.745,3.698-21.058,4.07-27.065,2.155c9.067,16.197,11.432,25.37,12.375,29.144c0.527,2.109,0.644,3.571,0.461,4.91c8.146-4.652,34.231-16.276,43.573-19.125C686.977,635.944,686.459,635.815,686,635.75z" />
                                                        <path @click="togglePosition('wrist-back-lt')" id="mfb_42"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('wrist-back-lt') }"
                                                            class="wrist-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M145.309,619.035c-11.382-4.813-18.439-8.452-17.564-14.473c-1.215,4.844-2.068,8.179-2.244,9.105c-0.667,3.5-4.164,10.214-6.167,18.333c-0.375,1.692-2.811,3.547-5.5,4.5c3.667-0.75,44.577,18.365,45.167,20.5c-1-4-1.25-8,7-27c1.483-3.416,3.387-6.993,5.604-10.733C168.979,623.079,156.313,623.688,145.309,619.035z" />
                                                        <path @click="togglePosition('hand-back-rt')" id="mfb_43"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('hand-back-rt') }"
                                                            class="hand-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M724.001,661c-1.445-3.854-8-7.667-10.333-8.667S705.75,644.25,701,642.25c-4.127-1.738-9.761-4.982-13.465-6.132c-9.342,2.85-35.428,14.474-43.573,19.125c-0.222,1.623-0.882,3.065-1.795,5.257c-1.667,4-0.666,16.167,0.334,19.5c1,3.334,4.166,22.334,5.833,26s3,8.167,3.667,10.5s7.667,32,10.167,34.333s5.666,1.834,7-0.5s0.5-7.5,0-10.833s-1.667-9.833-2-12.5s-2.334-10.5-3.334-14.166c-1-3.667,1.334-3.668,3-1.5c1.666,2.166,3.334,8.666,4.167,11.833s3.5,16.166,4.333,20.666s2.834,17.667,5.834,20.834s5.666,3.333,8.166,1s1.167-7.333,0.834-10.167s-2.5-19.166-2.834-23s-3.833-14.334-4.666-20.5s2.666-1.834,3-0.5s4.166,14.833,4.666,18.333s3,15.667,3.5,22.667s3.667,13,4.834,14.5s6,2.167,7.5,0s1.166-5.667,1-9.333s-1.5-22.167-1.5-25.667s-4.5-19.834-5-23.5s1.333-1.834,2-0.166c0.667,1.666,4.999,19.166,5.833,22.833s1.166,7.333,1.833,12s3.833,9,6.333,10.333s5.5-1.166,6.5-3.833s-1.5-15.167-1.833-23.333s-1.5-11.334-2.167-14c-0.667-2.667-3-18.167-3.833-22.5c-0.833-4.334-6.666-19-7.666-21.834s4.166,0.5,5.666,2.833s7.5,5.5,10.5,5.333s5.667-1.667,6-5.333S726.001,666.333,724.001,661z" />
                                                        <path @click="togglePosition('hand-back-lt')" id="mfb_44"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('hand-back-lt') }"
                                                            class="hand-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M113.833,636.5c-3.168,1.123-14.167,7-17.833,8.5s-5.833,6.5-10.167,9s-8.333,6-9,8.833s-5.5,4.333-5.5,7.333s2,5.333,6.879,6s12.621-8,14.121-9.5s2.5,0.5,1.833,2.333s-5.667,15-6.833,19.834c-1.167,4.833-3.833,17-4.5,21s-3,20.999-3.333,23.999s-3.333,15,1.167,18.334s7.833-2.334,9.833-7.667s1.5-11.833,2.667-14.5s4.333-19,6.333-22.5s2.833,1.166,1.667,4.166S97.333,727.833,97.333,730s-1.833,14-2.5,18s-1.333,14,0,18.167s7.167,1.666,9-0.5s3.667-11.167,4.5-16.5s1-14.167,2.531-20s3.636-16.333,5.469-19.167s3.833,0.334,3.333,2.5s-2.333,9.5-4,16.333s-1.5,14.5-3,21.334s-3.167,12.333,0,15.833s6.5,0.833,8.5-1.667S125.5,751,126.833,742.5s4.667-21.166,5.833-25.166c1.167-4.001,3.5-7.834,5.333-7.5c1.833,0.333-0.167,6-1,9.166s-5,20.667-5.167,26.334s2.5,7.833,5.667,6.5s4.333-6,5-8.834s2.667-8.666,3.167-12s4.167-16.166,6.167-20.334c2-4.166,2.833-9.332,6.673-27.332C162.346,665.333,160,661,159,657C158.411,654.865,117.5,635.75,113.833,636.5z" />
                                                        <path @click="togglePosition('hamstring-rt')" id="mfb_45"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('hamstring-rt') }"
                                                            class="hamstring-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M413.167,738.334C414,744.168,413.25,748.5,412,767s3.25,73.25,6.5,86.75s7,38,8.75,56.25c1.093,11.397,3.355,23.087,5.571,32.39c8.43,9.247,24.089,12.271,39.665,11.319c15.283-0.934,32.867-4.996,46.76-24.891c0.889-5.953,1.705-9.622,2.004-10.818c0.75-3,10.75-28,13.5-41.25s4.25-43.083,5.25-58.083s-4.499-54.001-5.833-61.667s-3.833-29.666-5.166-35.833s-4.334-21.667-4.834-25.667c-0.218-1.739-1.254-7.511-2.452-14c0,23.5-5.601,24.729-14.134,38.43C488.045,751.294,450.941,778.237,413.167,738.334z" />
                                                        <path @click="togglePosition('hamstring-lt')" id="mfb_46"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('hamstring-lt') }"
                                                            class="hamstring-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M297.066,718.642c-7.993-12.078-15.316-18.142-15.316-37.142c-1.5,8.5-8.25,43-9.75,54s-3,14.5-7.25,46.75s-1.25,76,2.75,93.5S280.25,912,282.75,925c14.239,23.213,32.047,27.719,48.263,28.709c17.666,1.079,33.441-2.949,40.654-15.376c1.667-5.833,6-44.5,8.167-58s9.5-61.333,10.5-78.667s1-34.999,0.167-40.999s-1.625-16.292-1-21.667C355.235,772.904,317.76,749.914,297.066,718.642z" />
                                                        <path @click="togglePosition('knee-back-rt')" id="mfb_47"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('knee-back-rt') }"
                                                            class="knee-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M472.486,953.709c-15.576,0.951-31.235-2.072-39.665-11.319c1.331,5.594,2.646,10.325,3.679,13.61c2.75,8.75,2.25,34.25,5.5,40.5c2.566,4.935,3.724,9.253,3.484,15.155c6.028-4.677,22.368-6.785,36.539-8.198c13.658-1.361,29.354,1.297,35.854,14.047c-1.023-13.899-1.763-29.888-1.628-46.754c0.15-18.787,1.655-32.959,2.996-41.932C505.354,948.713,487.77,952.775,472.486,953.709z" />
                                                        <path @click="togglePosition('knee-back-lt')" id="mfb_48"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('knee-back-lt') }"
                                                            class="knee-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M331.013,953.709c-16.216-0.99-34.024-5.496-48.263-28.709c2.5,13,3.25,32.25,4.25,53.5c0.655,13.917-0.084,29.658-1.164,42.445c2.574-20.91,19.106-19.136,35.64-17.488c16.633,1.658,33.267,3.272,35.69,9.876c-1.167-5.5,0.667-11.167,3-16s3.167-17.833,4-28.833s5.833-24.334,7.5-30.167C364.455,950.76,348.679,954.788,331.013,953.709z" />
                                                        <path @click="togglePosition('calf-rt')" id="mfb_49"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('calf-rt') }"
                                                            class="calf-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M482.023,1003.457c-14.171,1.413-30.511,3.521-36.539,8.198c-0.064,1.573-0.222,3.253-0.484,5.095c-1.25,8.75-7,65.25-7.5,84.75s7.5,36,10.5,40s3.75,15.5,4,21.75c0.127,3.173,1.801,16.722,3.811,30.928c5.639,7.736,15.869,11.903,25.566,11.521c11.76-0.464,25.933-3.604,30.46-12.624c0.124-3.28,0.258-6.378,0.413-9.074c0.75-13,4.75-46.75,7.5-74s3-44.75,1-62.25c-0.921-8.055-1.999-18.392-2.872-30.246C511.377,1004.754,495.682,1002.096,482.023,1003.457z" />
                                                        <path @click="togglePosition('calf-lt')" id="mfb_50"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('calf-lt') }"
                                                            class="calf-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M321.476,1003.457c-16.533-1.647-33.065-3.422-35.64,17.488c-0.569,6.737-1.232,12.655-1.836,17.055c-1.75,12.75-5,46-2.5,60s8.75,70.5,9,91.75c2.411,11.598,18.52,15.432,31.624,15.948c13.165,0.52,23.325-2.338,25.624-16.146c1.52-12.183,2.896-25.104,3.086-31.552c0.333-11.333,8.333-24,12.833-37.334s0.5-46.666-1.167-65.5s-4.167-36.333-5.333-41.833C354.743,1006.729,338.109,1005.115,321.476,1003.457z" />
                                                        <path @click="togglePosition('ankle-back-rt')" id="mfb_51"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('ankle-back-rt') }"
                                                            class="ankle-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M481.377,1205.698c-9.697,0.383-19.928-3.784-25.566-11.521c1.949,13.775,4.214,28.17,5.69,34.323c3,12.5,1,17.833-1.833,26.667s-2.334,14.333-1.334,21.999s0.667,17.5,0.5,24.5c-0.098,4.075-2.111,11.312-2.63,18.029c5.397-8.651,37.767-2.677,48.526,9.038c0.54-0.488,1.031-0.948,1.459-1.357c0.771-4.053,1.113-8.488,0.792-12.721c-0.999-13.15-1.991-21.145,2.987-33.769c-0.096-0.073-0.193-0.146-0.302-0.221C507.5,1279.167,508,1268,508,1259s1.25-24.25,2.25-32c0.793-6.143,1.114-21.391,1.587-33.926C507.31,1202.095,493.137,1205.234,481.377,1205.698z" />
                                                        <path @click="togglePosition('ankle-back-lt')" id="mfb_52"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('ankle-back-lt') }"
                                                            class="ankle-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M322.124,1205.698c-13.104-0.517-29.212-4.351-31.624-15.948c0.25,21.25,4.125,51.5,4.25,58.125s-1.25,26.75-1,28.625s0.25,3.75-0.875,3.75c6.082,14.415,4.342,25.212,3.644,34.406c-0.388,5.104,0.181,9.513,1.315,14.177c10.5-13.499,47.957-20.15,48.229-7.491c-0.177-6.154-1.244-13.505-2.062-20.509c-1.5-12.834,1.833-27.333,2.167-31.167s-4.5-18.5-5.833-25.5s2.167-19.166,4.167-31.333c0.862-5.245,2.096-14.051,3.247-23.281C345.448,1203.36,335.289,1206.218,322.124,1205.698z" />
                                                        <path @click="togglePosition('sole-rt')" id="mfb_53"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('sole-rt') }"
                                                            class="sole-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M456.204,1319.696c-0.372,4.823,0.025,9.38,2.463,12.305c6.573,7.889,13.334,10.333,26.667,7.166c9.396-2.231,15.717-7.104,19.396-10.433C493.971,1317.02,461.602,1311.045,456.204,1319.696z" />
                                                        <path @click="togglePosition('sole-lt')" id="mfb_54"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('sole-lt') }"
                                                            class="sole-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M297.833,1328.833C300.167,1331,310.5,1338,321,1340.512s19.167-1.512,23-7.179c1.741-2.574,2.21-6.868,2.062-11.991C345.791,1308.683,308.333,1315.334,297.833,1328.833z" />
                                                        <path @click="togglePosition('foot-back-rt')" id="mfb_55"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('foot-back-rt') }"
                                                            class="foot-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M506.981,1314.656c0.321,4.232-0.021,8.668-0.792,12.721c0.792-0.758,1.396-1.358,1.812-1.71c2.167-1.834,16-5.666,21.5-7.5s7.333-7.166,7.666-10.166s0.5-2.667,1.834-5.834s-5.167-7.5-6-7.5s-2,0-2-1.5s-3.667-4.333-5.167-4.333s-3-1-3.5-2.5s-6.667-3.833-8.833-3.5c-2.058,0.316-1.715-0.571-3.532-1.946C504.99,1293.512,505.982,1301.506,506.981,1314.656z" />
                                                        <path @click="togglePosition('foot-back-lt')" id="mfb_56"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('foot-back-lt') }"
                                                            class="foot-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M296.519,1314.656c0.699-9.194,2.438-19.991-3.644-34.406c-1.125,0-2.875,1.375-3.125,2.625s-2.375,0.625-4,0.125s-6.625,4.5-6.75,5.125s-0.25,1.25-2.25,1.125s-5.75,3.125-5.875,4.125s-1.208,1.792-2.875,1.958s-4.167,3-5.167,5.334s0.833,4.833,1.667,9.166s6.667,9.333,18.833,12.167s12.167,4.666,14.5,6.833C296.699,1324.169,296.13,1319.761,296.519,1314.656z" />
                                                    </svg>
                                                </template>
                                                <template x-if="selectedGender === 'Female' && bodyView === 'front'">
                                                    <svg version="1.1" xmlns="http://www.w3.org/2000/svg"
                                                        viewBox="0 0 680 1320" class="pt-body-map-svg">
                                                        <image overflow="visible" x="0" y="0" width="680" height="1320" preserveAspectRatio="none" href="<?= base_url() ?>/assets/img/f-modela.png" />
                                                        <path @click="togglePosition('head')" id="ffb_1"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('head') }"
                                                            class="head pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M394.245,96.852c0,0.647-0.071,1.804-0.204,3.341c-0.541,6.214-2.149,18.875-4.663,31.473c-2.145,10.751-4.946,21.444-8.3,28.02c-1.686,3.839-6.631,8.759-10.528,12.226c-7.165,6.374-15.553,10.22-27.271,10.22c-11.366,0-18.5-3.142-26.037-9.029c-4.459-3.483-10.358-7.927-13.83-13.25c-3.093-3.638-7.286-13.773-10.496-26.914c-2.298-9.411-4.087-20.362-4.608-31.584c-0.101-2.172-0.16-4.353-0.16-6.536c0-16.455,0.384-29.87,3.598-40.511c6.587-21.808,24.508-35.475,50.414-35.475C402.167,18.833,394.245,81.727,394.245,96.852z M281.25,97.125c-2.875,0.625-4.125,8.25-3.125,13.625s3.909,14.25,6.455,18.75c2.337,4.131,4.847,9.557,8.337,3.439c-2.298-9.411-4.087-20.362-4.608-31.584C285.986,99.067,283.102,96.723,281.25,97.125z M396,132.625c1.5-2.375,4.375-8.875,5.75-12.625s2.875-14.25,2.375-18.875s-4.75-4.875-6.5-2.25c-0.807,1.21-2.197,1.536-3.584,1.318c-0.541,6.214-2.149,18.875-4.663,31.473C391.777,136.98,394.818,134.495,396,132.625z" />
                                                        <path @click="togglePosition('neck')" id="ffb_2"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('neck') }"
                                                            class="neck pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M315.245,235.186c7.666-1.333,14,3.667,18.333,7.667s11.666,4,15.333,0c3.667-4,12.001-9.333,24.334-7.333s16.333-1,26.333-6c13.203-6.602,19.454-9.105,36.681-14.544c-4.235-0.279-8.442-0.39-12.514-0.622c-17.5-1-38.957-4.63-42.5-13.333c-4.079-10.019-3.245-27.352-0.167-41.333c-1.686,3.839-6.631,8.759-10.528,12.226c-7.165,6.374-15.553,10.22-27.271,10.22c-11.366,0-18.5-3.142-26.037-9.029c-4.459-3.483-10.358-7.927-13.83-13.25c0.333,2.167,2.75,18.772,1.833,32.25c-0.912,13.398-10.762,16.644-31.612,20.584c-8.076,1.526-21.371,2.995-29.388,3.666c20.666,3.5,43.333,10.5,47.333,13.5S307.579,236.519,315.245,235.186z" />
                                                        <path @click="togglePosition('chest')" id="ffb_3"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('chest') }"
                                                            class="chest pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M443.389,320.851c-1.799-4.795-3.164-9.618-2.81-16c0.434-7.804,1.971-18.29,1.593-28.995c-0.712-20.142-8.204-41.059-42.594-46.337c-10,5-14,8-26.333,6s-20.667,3.333-24.334,7.333c-3.667,4-11,4-15.333,0s-10.667-9-18.333-7.667c-7.666,1.333-19.667-2.333-23.667-5.333c-32.877,3.202-47.718,24.43-48.082,49.281c-0.053,3.622,0.198,7.319,0.749,11.05c1.906,12.904-0.123,23.486-2.841,33.069c-3.46,12.201-7.175,14.914-7.034,34.474c1.25,8,5.125,16.75,8.875,21.25c0.494,4.944,3.649,20.29,5.687,28.839c0.539,2.259,1,4.043,1.313,5.036c0.467,1.478,1.176,8.086,1.885,16.806c2.263,3.992,7.449,32.313,48.83,14.238c12.048-5.262,24.116-13.146,41.201-13.146c17.085,0,30.371,8.46,41.064,13.26c40.021,17.962,46.986-6.785,50.044-16.517c0.871-10.137,1.665-17.716,1.976-18.765c1-3.375,5.166-24.208,5.833-30.042c3.333-4,7.917-15,8.333-19.416C451.935,339.241,446.857,330.096,443.389,320.851z" />
                                                        <path @click="togglePosition('breasts')" id="ffb_4"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('breasts') }"
                                                            class="breasts pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M443.389,320.851c-16.477-44.995-66.144-13.998-101.228-13.998s-84.915-32.333-100.757,16.401c-3.46,12.201-7.175,14.914-7.034,34.474c1.25,8,5.125,16.75,8.875,21.25c23,29.375,52.834,11.538,67-1c8.393-7.428,20.5-14.811,31.916-14.811c9.584,0,18.084,4.821,27.584,12.811c22,18.503,54,26.625,71.333,2.708c3.333-4,7.917-15,8.333-19.416C451.935,339.241,446.857,330.096,443.389,320.851z" />
                                                        <path @click="togglePosition('abdomen')" id="ffb_5"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('abdomen') }"
                                                            class="abdomen pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M383.226,444.009c-10.693-4.799-23.979-13.26-41.064-13.26c-17.085,0-29.153,7.884-41.201,13.146c-41.381,18.075-46.567-10.247-48.83-14.238c1.571,19.306,3.148,48.961,2.115,56.194c-1.135,7.941-9.276,28.039-14.799,41.473c3.636,7.516,25.04,39.648,101.913,39.648c76.873,0,99.986-31.362,104.039-39.648c-2.225-5.323-4.486-11.973-5.403-14.723c-1.25-3.75-6.75-17-9.25-23.25c-1.723-4.308,0.592-39.376,2.524-61.86C430.212,437.224,423.246,461.971,383.226,444.009z" />
                                                        <path @click="togglePosition('pelvis')" id="ffb_6"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('pelvis') }"
                                                            class="pelvis pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M447.745,532.352c-0.733-1.333-1.538-3.092-2.347-5.027c-4.053,8.286-27.166,39.648-104.039,39.648c-76.873,0-98.277-32.132-101.913-39.648c-1.779,4.327-3.287,7.963-4.201,10.277c-0.718,1.819-4.753,12.178-9.266,28.098c20.901,5.683,66.602,53.919,86.013,79.232c5.745,7.492,9.585,12.977,10.419,14.754c15.333,17.167,28.667,12.5,40.834-0.834c0.847-1.714,4.106-7.152,9.088-14.609c16.61-24.865,56.122-72.163,85.544-78.591C453.102,546.989,448.684,534.059,447.745,532.352z" />
                                                        <path @click="togglePosition('shoulder-rt')" id="ffb_7"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('shoulder-rt') }"
                                                            class="shoulder-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M243.496,279.133c0.364-24.852,15.205-46.08,48.082-49.281c-4-3-26.667-10-47.333-13.5c-8.017,0.671-36.833-0.833-45.5,44.5c-1.326,6.935-6.612,29.151-8.441,49.643C198.757,297.442,235.279,295.249,243.496,279.133z" />
                                                        <path @click="togglePosition('shoulder-lt')" id="ffb_8"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('shoulder-lt') }"
                                                            class="shoulder-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M442.172,275.855c5.073,20.997,49.579,18.889,52.073,36.997c0-5.5-5-59.75-19-79.25c-10.742-14.963-25.018-17.708-38.986-18.628c-17.227,5.439-23.478,7.943-36.681,14.544C433.968,234.797,441.46,255.713,442.172,275.855z" />
                                                        <path @click="togglePosition('arm-rt')" id="ffb_9"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('arm-rt') }"
                                                            class="arm-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M241.404,323.253c2.718-9.583,4.747-20.165,2.841-33.069c-0.551-3.731-0.802-7.429-0.749-11.05c-8.217,16.115-44.739,18.309-53.192,31.362c-0.268,3.007-0.463,5.978-0.559,8.857c-0.697,20.911-17.797,65.556-22.819,82.598c1.973,21.535,38.65,20.571,48.624,11.675c0.842-2.145,1.608-3.973,2.195-5.273c2.333-5.167,15.667-39.667,16.625-50.625C234.229,338.167,237.944,335.454,241.404,323.253z" />
                                                        <path @click="togglePosition('arm-lt')" id="ffb_10"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('arm-lt') }"
                                                            class="arm-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M517.358,401.382c-0.201-0.769-0.409-1.559-0.633-2.391c-2.22-8.277-5.535-19.675-10.48-34.389c-3.74-11.129-6.349-20.294-8.152-27.713c-1.16-4.771-1.988-8.82-2.571-12.207c-0.995-5.78-1.276-9.627-1.276-11.83c-2.494-18.108-47-16-52.073-36.997c0.378,10.705-1.159,21.191-1.593,28.995c-0.355,6.382,1.011,11.205,2.81,16c3.469,9.245,8.547,18.391,6.022,38.418c0.333,1.917,1.834,4.083,2.667,6.916c0.833,2.834,7.334,22.667,10.334,30.833c1.362,3.709,3.618,8.688,5.8,13.723C473.072,423.191,524.631,432.896,517.358,401.382z" />
                                                        <path @click="togglePosition('elbow-rt')" id="ffb_11"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('elbow-rt') }"
                                                            class="elbow-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M166.926,401.95c-0.381,1.295-0.701,2.449-0.931,3.402c-3.25,13.5-5.75,23.5-9.5,29.75c-1.344,2.239-4.423,8.375-7.957,16.714c8.213-9.979,21.624-12.289,31.76-7.811c10.472,4.626,18.204,17.605,19.489,33.772c0.413-1.687,0.739-3.183,0.957-4.425c1.667-9.5,6.5-29,8-37.667c1.123-6.486,4.299-15.679,6.805-22.06C205.576,422.521,168.898,423.484,166.926,401.95z" />
                                                        <path @click="togglePosition('elbow-lt')" id="ffb_12"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('elbow-lt') }"
                                                            class="elbow-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M504.594,444.005c11.671-5.155,25.484-5.065,32.105,9.867c-1.364-3.261-2.682-6.233-3.891-8.824c-1.132-2.424-2.169-4.515-3.064-6.196c-6.25-11.75-8-20-9-23.75c-0.469-1.759-1.437-6.279-3.387-13.72c7.272,31.514-44.286,21.81-49.147,9.359c2.623,6.052,5.139,12.183,5.866,16.277c0.87,4.895,2.834,15.834,4.5,21.334c0.842,2.78,2.11,9.819,3.504,17.005c1.362,7.03,2.845,14.2,4.163,17.662C481.555,462.252,491.784,449.663,504.594,444.005z" />
                                                        <path @click="togglePosition('forearm-rt')" id="ffb_13"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('forearm-rt') }"
                                                            class="forearm-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M180.299,444.005c-10.137-4.478-23.547-2.168-31.76,7.811c-6.328,14.935-14.119,36.964-16.043,56.536c-4.38,44.525-10.921,61.208-15.92,74.535c1.766,4.367,7.199,6.687,12.375,8.934c5.517,2.394,14.79,4.127,20.007,3.178c2.049-4.53,4.27-9.329,6.538-13.397c8.5-15.25,21.75-43.417,28.75-59.083c6.084-13.618,12.796-33.527,15.543-44.742C198.503,461.61,190.771,448.631,180.299,444.005z" />
                                                        <path @click="togglePosition('forearm-lt')" id="ffb_14"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('forearm-lt') }"
                                                            class="forearm-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M555.942,591.821c5.137-2.229,10.528-4.53,12.336-8.833c-0.175-0.452-0.352-0.911-0.533-1.386c-6.5-17-11.5-47.25-15-73.25c-2.464-18.305-9.761-39.461-16.046-54.48c-6.621-14.932-20.435-15.022-32.105-9.867c-12.81,5.658-23.039,18.247-18.349,39.014c2.667,7,11,35,20,52c7.483,14.136,23.78,47.339,29.779,59.996C541.258,595.928,550.457,594.202,555.942,591.821z" />
                                                        <path @click="togglePosition('wrist-rt')" id="ffb_15"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('wrist-rt') }"
                                                            class="wrist-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M128.95,591.821c-5.177-2.247-10.61-4.566-12.375-8.934c-0.683,1.821-1.338,3.582-1.955,5.34c-2.742,7.825-5.627,12.177-8.158,14.688c6.81-0.805,13.795,1.275,19.601,4.923c6.229,3.915,11.635,4.602,13.336,9.767c1.027-3.539,3.603-9.493,6.953-16.841c0.824-1.808,1.699-3.763,2.605-5.765C143.74,595.948,134.467,594.215,128.95,591.821z" />
                                                        <path @click="togglePosition('wrist-lt')" id="ffb_16"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('wrist-lt') }"
                                                            class="wrist-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M558.829,607.838c7.824-4.917,17.79-6.998,26.583-2.986c-9.072-4.698-11.06-6.172-17.134-21.864c-1.808,4.303-7.199,6.604-12.336,8.833c-5.485,2.381-14.685,4.107-19.918,3.194c1.216,2.565,2.01,4.29,2.221,4.838c1.25,3.25,5.625,12.75,5.75,15.5c0.057,1.237,0.467,4.698,1.117,9.019C543.745,612.54,550.563,613.033,558.829,607.838z" />
                                                        <path @click="togglePosition('hand-rt')" id="ffb_17"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('hand-rt') }"
                                                            class="hand-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M126.063,607.838c-5.806-3.648-12.791-5.729-19.601-4.923c-2.199,2.181-4.13,2.973-5.467,3.438c-2.875,1-20.625,11.625-26.375,15.25s-8.625,9.375-14.25,12.125s-8.5,6.875-10,8.625s-6.625,7.5-6.625,9.875s4.375,3.75,8,2.875s11.75-8.625,15.75-12.375s9.5-4.875,12.25-4.875s2.625,3.125,1.875,4.5s-2.875,8.25-4,13.625c-1.125,5.375-1,11.875-1.875,14s-5,19.375-5.625,23.625s-2.625,15.5,0,19s6,1.25,7.125-1.375s3.625-14.125,4.086-16.875c0.461-2.75,6.789-21.125,7.414-22.75s3.125,2.625,2.25,5.75s-2.375,11.75-4.75,18.5s-2.625,14.125-3.375,17.5s-1.75,8.125-1.5,11.5s3.125,5.875,5.5,4.625s4.875-9.5,5.5-12.5s4-14.375,5.625-18.375s3-20.5,4-23s1.875,1.125,1.25,2.75s-3.375,18-3.75,21.625s-3.5,14.875-2.625,19.125s5.125,3.5,6.75,1.75s2.5-7.125,3-9.75s4.125-13.375,5.427-17.5c1.302-4.125,3.448-16.25,4.073-20.25s2-1.625,1.125,1.75s-0.875,11.875-1.75,14.25s-1,8.125-1.75,9.625s-2.75,5.875-1,9s5,1.5,5.875,0.125s3.75-10.625,5-13.375s2.625-11,3.75-15.875c1.125-4.875,3.208-11,4.375-17.499c1.167-6.5,1.333-14,2.5-18.334c1.167-4.333,4.5-18.666,4.667-23c0.023-0.589,0.196-1.409,0.487-2.413C137.699,612.44,132.293,611.753,126.063,607.838z" />
                                                        <path @click="togglePosition('hand-lt')" id="ffb_18"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('hand-lt') }"
                                                            class="hand-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M629.578,635.019c-3.334-5.167-13.666-10-17-13.5c-3.334-3.5-17.833-11.833-27.166-16.667c-8.793-4.012-18.759-1.931-26.583,2.986c-8.266,5.195-15.084,4.702-13.717,16.534c0.795,5.289,1.951,11.865,3.258,17.231c2.375,9.75,2.125,16.25,3.5,22.375c1.375,6.124,4.875,14.499,5.75,21.249s3.375,7.25,5.5,15.25s6.875,8.375,8.125,6.125s0.375-7.5-0.375-8.5s-1.5-3.125-1.875-5.25s-1.625-8.375-2.125-11.5s-3.125-13.125-2.25-14.5s3.5,4,3.75,5.875s3,14.875,5,21.25s4,18.5,7.125,22.875s7.125,1.125,7.125-2.875s-3-17.125-3.25-20s-3.875-20-4.375-21.625s2.5-1.125,2.75,0.25s1.75,10.625,3,14.375s5,18.125,5.5,20.75s2,14.125,6.125,16.25s5.875-2.125,6.25-5.875s-5.5-30-6.375-34.5s-4.375-16.875-3-18.125c1.375-1.249,4.875,11.75,5.5,15.75s4.375,22.875,5.875,26.625s5.75,4.75,7.5,1.5s-1.5-24.375-1.875-31.375s-4.375-14.249-4.5-21.25c-0.125-7-5.25-20.5-4.834-22.708c0.499-2.646,9.167,0.333,12.167,2.667c3,2.333,8.5,8.5,11.5,10s8.833,3.833,10.167,0C637.079,642.852,632.912,640.186,629.578,635.019z" />
                                                        <path @click="togglePosition('thigh-rt')" id="ffb_19"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('thigh-rt') }"
                                                            class="thigh-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M225.979,565.7c-8.939,31.535-19.756,84.918-10.4,137.151c1.925,10.749,29.666,157,32.416,171.75c0.446,2.394,1.164,5.843,2.016,10.031c54.814-4.183,72.884,49.144,80.681,10.055c-0.334-28.322-1.681-73.09-2.697-91.586c-0.494-9-1.657-28.941,3.583-60.582c2.38-14.367,13.417-54.918-9.167-82.833c-0.834-1.777-4.674-7.262-10.419-14.754C292.581,619.62,246.881,571.383,225.979,565.7z" />
                                                        <path @click="togglePosition('thigh-lt')" id="ffb_20"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('thigh-lt') }"
                                                            class="thigh-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M372.333,644.243c-4.981,7.457-8.241,12.896-9.088,14.609c-22,24.165-15.5,60.25-10.5,83.75s4,49.25,3.75,59.5c-0.192,7.873-2.694,56.297-3.015,88.533c7.488,47.217,22.265-11.783,80.56-5.816c0.635-3.859,1.253-7.717,1.87-11.301c1.666-9.666,18.001-92.666,21.001-108.666s14.579-62.191,14.583-105.25c0.003-32.74-7.137-68.625-13.618-93.951C428.455,572.08,388.943,619.377,372.333,644.243z" />
                                                        <path @click="togglePosition('knee-rt')" id="ffb_21"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('knee-rt') }"
                                                            class="knee-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M250.011,884.633c3.118,15.324,8.045,40.617,8.183,61.056c9.946,48.058,48.957,36.435,64.312,13.893c0.233-1.731,0.557-3.249,0.989-4.48c3.25-9.25,7-21.25,7.25-44c0.047-4.254,0.023-9.9-0.053-16.414C322.895,933.776,304.825,880.45,250.011,884.633z" />
                                                        <path @click="togglePosition('knee-lt')" id="ffb_22"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('knee-lt') }"
                                                            class="knee-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M353.48,890.635c-0.097,9.738,0.006,17.998,0.431,23.219c1.833,22.5,4.167,31.666,7.667,44.5c15.167,23.998,59.667,38.498,64.917-16.002c0-11.75,2.083-30.834,4.083-39.166c1.259-5.246,2.386-11.81,3.463-18.367C375.745,878.852,360.969,937.852,353.48,890.635z" />
                                                        <path @click="togglePosition('leg-rt')" id="ffb_23"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('leg-rt') }"
                                                            class="leg-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M258.194,945.688c0.056,8.378-0.69,15.94-2.699,21.663c-9.481,27.008-3.25,94.75,0,112s21.25,99.75,24.084,121.502c0.292,2.238,0.427,4.588,0.471,6.978c7.033-6.858,20.668-9.863,28.878-8.069c4.987,1.089,8.275,3.628,11.094,7.459c-2.393-9.663-1.715-19.744-1.028-34.869c0.75-16.5,6.75-83.5,9.75-105.25s0.75-46.25-2.5-62c-2.817-13.653-5.256-34.25-3.739-45.52C307.151,982.123,268.141,993.746,258.194,945.688z" />
                                                        <path @click="togglePosition('leg-lt')" id="ffb_24"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('leg-lt') }"
                                                            class="leg-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M361.578,958.354c3.5,12.832-5.166,55.332-7,75.166c-1.834,19.832,5,54.5,5.167,66.334c0.167,11.832,3.166,42.5,4.833,56.832c1.667,14.334,2.333,41.168-0.667,53.5c3.302-5.502,5.874-9.074,12.053-10.424c8.796-1.922,21.821,0.66,28.281,8.59c0.5-9.5,5.25-38.25,14.75-79.25s12.75-69.75,14.5-100.5c1.75-30.75-0.5-49.75-2.25-55s-4.75-19.5-4.75-31.25C421.245,996.852,376.745,982.352,361.578,958.354z" />
                                                        <path @click="togglePosition('ankle-rt')" id="ffb_25"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('ankle-rt') }"
                                                            class="ankle-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M308.929,1199.762c-8.211-1.794-21.846,1.211-28.878,8.069c0.207,10.988-1.584,22.862,0.196,29.022c1.613,5.583,2.301,5.904,1.31,9.828c7.505-4.416,35.265-5.709,42.285,2.941c-0.564-3.49-1.649-7.012-2.346-9.521c-1.25-4.5,0.25-8.75,1.75-11.25s0.75-8.5-2.5-19c-0.271-0.875-0.504-1.752-0.722-2.631C317.204,1203.39,313.915,1200.851,308.929,1199.762z" />
                                                        <path @click="togglePosition('ankle-lt')" id="ffb_26"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('ankle-lt') }"
                                                            class="ankle-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M375.964,1199.762c-6.179,1.35-8.751,4.922-12.053,10.424c-3,12.334-3.166,15.168-1.166,22.334c2,7.168,0,8.5-1.833,18c4.667-11.668,38.198-9.256,42-3.5c-1.666-4.334,0.5-5.5,1.833-12.5s-1-16.668-0.5-26.168C397.785,1200.422,384.76,1197.84,375.964,1199.762z" />
                                                        <path @click="togglePosition('foot-rt')" id="ffb_27"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('foot-rt') }"
                                                            class="foot-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M281.557,1246.682c-0.34,1.347-0.877,3.116-1.643,5.672c-3,10-9.334,16.832-12.5,22c-3.166,5.166-0.5,7.832,2.833,9.666c3.333,1.832,3.333-0.5,4.833,0.666c1.5,1.168,12.334,0.5,13.5,0.168c1.166-0.334,1.5-0.668,5.167,0.832s8.833-2.332,10.667-0.666c1.834,1.666,10,1.666,12.666,1.404c2.666-0.262,5.334-5.238,5.834-6.738s0.333-3,1-5s1.166-6.166-0.167-9c-1.333-2.832-1.5-3.332,0-8.332c0.664-2.211,0.543-4.961,0.095-7.73C316.821,1240.973,289.062,1242.266,281.557,1246.682z" />
                                                        <path @click="togglePosition('foot-lt')" id="ffb_28"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('foot-lt') }"
                                                            class="foot-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M360.912,1250.52c-1.833,9.5,2.666,9.834,0.333,14.166c-2.333,4.334-1.333,10.5-0.167,11.5c1.166,1-1.333,2.5,3,7.168c4.333,4.666,13.834,2.666,15.334,2.166s3-1,4,0.201c1,1.203,6.5,0.633,7.666,0c1.166-0.631,3.334-1.201,4-0.318c0.666,0.883,5.167-0.383,7.5-0.049s5.834-1.168,8.167-0.834c2.333,0.332,7.167-2,7-6.5s-2.833-6.166-4.833-9.166s-8.334-17.5-10-21.834C399.11,1241.264,365.579,1238.852,360.912,1250.52z" />
                                                    </svg>
                                                </template>
                                                <template x-if="selectedGender === 'Female' && bodyView === 'back'">
                                                    <svg version="1.1" xmlns="http://www.w3.org/2000/svg"
                                                        viewBox="0 0 680 1320" class="pt-body-map-svg">
                                                        <image overflow="visible" x="0" y="0" width="680" height="1320" preserveAspectRatio="none" href="<?= base_url() ?>/assets/img/f-modelb.png" />
                                                        <path @click="togglePosition('head-back')" id="ffb_29"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('head-back') }"
                                                            class="head-back pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M385.356,157.415c0.777-1.884,1.419-3.543,1.733-4.6c8.91-30.064,10.593-68.02,7.453-84.763C387.5,30.5,368.5,18.687,339.467,18.687c-24.545,0-45.634,15.813-51.082,50.793c-0.607,3.894-0.718,18.188-0.385,24.688s5.167,38.333,6.5,51.166c0.402,3.874,1.295,7.53,2.367,10.833C311.74,171.064,368.674,171.289,385.356,157.415z" />
                                                        <path @click="togglePosition('neck-back')" id="ffb_30"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('neck-back') }"
                                                            class="neck-back pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M418.288,214.58c-24.707-4.058-43.897-6.108-38.521-44.124c0.074-0.529,3.383-7.699,5.589-13.042c-16.683,13.874-73.616,13.65-88.489-1.248c2.479,7.635,5.935,13.355,6.633,15.333c1,2.833,1.101,23.757-0.833,27.333c-4.764,8.81-20.45,14.072-36.135,16.958C291.887,219.835,396.844,219.564,418.288,214.58z" />
                                                        <path @click="togglePosition('back')" id="ffb_31"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('back') }"
                                                            class="back pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M446.059,310.366c1.042-6.596,4.563-15.113,6.822-24.408c1.684-6.926,2.669-14.283,1.402-21.604c-1.211-6.999-8.583-33.088-27.918-48.359c-2.739-0.525-5.439-0.982-8.077-1.415c-21.444,4.984-126.401,5.255-151.756,1.211c-2.954,0.544-5.906,1.001-8.787,1.383c-20.905,14.732-28.538,41.156-28.638,52.963c-0.051,6.076,0.717,11.467,1.741,16.199c1.65,7.623,3.969,13.524,4.624,17.745c0.934,6.021,4.098,12.505,3.345,30.311c0.696-0.763,1.362-0.075,1.6,1.775c0.333,2.583,0.414,8.647,0.584,14.167c0.833,27.167,8.25,62.417,10.5,74.417c0.864,4.607,2.133,12.61,3.412,21.707c12.51,3.593,36.984,6.452,64.054,7.054c8.353,0.186,16.951-1.671,25.52-1.713c8.629-0.043,17.228,1.729,25.513,1.458c24.94-0.817,47.03-3.692,58.604-7.104c0.909-7.375,1.759-13.759,2.148-15.152c1.348-4.822,7.622-41.454,8.5-45.25c2.354-10.18,2.502-27.106,3.25-30c0.749-2.893,0.702-21.669,1.75-21.75c0.085-0.006,0.299,0.349,0.618,0.999C444.572,327.207,444.675,319.114,446.059,310.366z" />
                                                        <path @click="togglePosition('loin')" id="ffb_32"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('loin') }"
                                                            class="loin pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M344.485,451.798c-8.569,0.042-17.167,1.899-25.52,1.713c-27.069-0.602-51.543-3.461-64.054-7.054c2.051,14.595,4.126,32.012,4.588,42.793c0.75,17.5-3,26-8.75,39.25c-2.334,5.377-6.521,15.532-11.106,27.505c12.579-6.673,39.644-11.567,58.938-11.567c26.517,0,27.864,9.913,46.273,9.913c17.06,0,23.347-9.685,46.268-9.805c19.26-0.1,44.073,7.602,54.367,15.691c-3.004-8.806-5.876-17.667-8.824-23.904c-4.333-9.167-11.751-27.5-12.667-31.583c-1.039-4.633,0.9-27.839,1.5-32.5c0.353-2.753,1.789-15.457,3.102-26.098c-11.573,3.412-33.664,6.287-58.604,7.104C361.713,453.527,353.114,451.755,344.485,451.798z" />
                                                        <path @click="togglePosition('buttocks')" id="ffb_33"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('buttocks') }"
                                                            class="buttocks pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M344.855,554.351c-18.409,0-19.756-9.913-46.273-9.913c-19.295,0-46.359,4.894-58.938,11.567c-6.713,17.528-14.282,38.953-18.144,54.995c-5.731,23.808-6.991,46.636-7.209,63.701c29.158,39.25,78.172,59.463,116.954,24c0.208-1.105,0.721-1.672,1.672-2.2c1.5-0.834,5.25-6.916,6.25-8.75c1-1.834-0.5-4.25,2.667-4.25c3.166,0,2.166,2.167,3.083,4.417c0.917,2.25,5.25,6.833,6.75,9.25c0.244,0.393,0.419,0.699,0.549,0.957c38.419,35.822,87.09,16.505,116.522-22.031c-0.555-18.68-3.028-36.468-5.238-50.094c-3-18.5-9-41.667-13.666-53.667c-1.491-3.835-2.932-7.959-4.343-12.096c-10.294-8.089-35.107-15.792-54.367-15.691C368.202,544.666,361.916,554.351,344.855,554.351z" />
                                                        <path @click="togglePosition('shoulder-back-rt')" id="ffb_34"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('shoulder-back-rt') }"
                                                            class="shoulder-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M454.283,264.354c1.267,7.32,0.281,14.678-1.402,21.604c15.378,16.313,36.147,29.67,48.012,42.064c-2.872-15.51-2.674-29.3-12.393-66.522c-9.696-37.136-34.926-40.146-61.182-45.321c-0.318-0.063-0.636-0.124-0.953-0.184C445.7,231.266,453.072,257.356,454.283,264.354z" />
                                                        <path @click="togglePosition('shoulder-back-lt')" id="ffb_35"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('shoulder-back-lt') }"
                                                            class="shoulder-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M230.848,286.337c-0.051-6.076,0.717-11.467,1.741-16.199c0.1-11.807,7.733-38.231,28.638-52.963c-3.144,0.418-6.203,0.747-9.078,0.993c-19.5,1.667-29.999,7.166-40.666,17.666s-12.833,29-16.5,42.167s-6.167,32.833-8.667,47.667c-0.185,1.098-0.394,2.236-0.618,3.4C193.799,316.474,215.07,302.938,230.848,286.337z" />
                                                        <path @click="togglePosition('arm-back-rt')" id="ffb_36"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('arm-back-rt') }"
                                                            class="arm-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M510.415,444.132c8.355-3.299,16.792-6.843,19.493-19.357c-2.97-9.552-5.826-22.777-10.408-36.525c-2.616-7.848-10.031-27.096-16.289-50.052c-0.987-3.621-1.718-6.936-2.318-10.176c-11.864-12.394-32.634-25.751-48.012-42.064c-2.26,9.295-5.78,17.813-6.822,24.408c-1.384,8.748-1.486,16.841-1.19,24.633c3.607,7.351,20.851,53.065,21.882,55.501c1.122,2.652,13.73,35.901,15.75,40c0.62,1.258,1.399,3.698,2.203,6.554C491.26,445.68,500.016,448.238,510.415,444.132z" />
                                                        <path @click="togglePosition('arm-back-lt')" id="ffb_37"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('arm-back-lt') }"
                                                            class="arm-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M235.471,304.082c-0.655-4.221-2.974-10.122-4.624-17.745c-15.777,16.601-37.049,30.137-48.632,42.73c-2.809,14.561-8.511,33.735-12.215,43.767c-4,10.833-11.333,33.333-15.333,47.333c-0.271,0.947-0.549,1.88-0.833,2.804c2.254,13.99,11.089,17.709,19.833,21.162c9.812,3.874,18.164,1.82,24.583-5.67c2.1-7.862,12.472-30.725,17.083-43.129c4.834-13,21.75-56.583,22.667-59.333c0.26-0.781,0.54-1.305,0.816-1.608C239.569,316.587,236.405,310.102,235.471,304.082z" />
                                                        <path @click="togglePosition('elbow-back-rt')" id="ffb_38"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('elbow-back-rt') }"
                                                            class="elbow-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M519.719,475.093c17.666-5.388,26.376-3.416,31.052,0.222c-3.518-10.317-7.057-17.939-8.021-19.565c-1.571-2.652-5.5-13.5-10-23.25c-0.994-2.155-1.924-4.77-2.842-7.725c-2.701,12.514-11.138,16.058-19.493,19.357c-10.399,4.106-19.155,1.547-25.712-7.079c1.814,6.445,3.757,15.015,4.297,16.946c1.395,4.992,3.128,13.186,4.25,18.25c0.746,3.363,1.606,9.433,4.882,20.598C500.495,483.172,513.375,477.027,519.719,475.093z" />
                                                        <path @click="togglePosition('elbow-back-lt')" id="ffb_39"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('elbow-back-lt') }"
                                                            class="elbow-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M173.667,444.132c-8.744-3.453-17.579-7.172-19.833-21.162c-3.906,12.737-8.939,23.293-12.668,31.529c-2.147,4.742-5.686,12.941-8.969,21.789c4.363-4.216,12.979-7.047,32.165-1.196c6.256,1.908,18.88,7.908,21.493,17.354c2.268-8.254,4.665-21.363,6.144-25.947c1.666-5.167,4.666-20.333,6-27c0.061-0.306,0.149-0.66,0.25-1.038C191.831,445.953,183.479,448.006,173.667,444.132z" />
                                                        <path @click="togglePosition('forearm-back-rt')" id="ffb_40"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('forearm-back-rt') }"
                                                            class="forearm-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M572.271,579.668c-6.903-23.147-12.489-67.07-15.521-82.418c-1.548-7.837-3.76-15.422-5.979-21.935c-4.676-3.638-13.386-5.609-31.052-0.222c-6.344,1.934-19.224,8.08-21.587,17.755c1.656,5.645,3.928,12.588,7.118,21.152c9.197,24.688,23.002,50.249,35.914,77.07c0.09,0.187,0.26,0.683,0.494,1.392c5.866-0.635,13.676-2.687,18.501-4.877C566.249,584.819,570.627,582.546,572.271,579.668z" />
                                                        <path @click="togglePosition('forearm-back-lt')" id="ffb_41"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('forearm-back-lt') }"
                                                            class="forearm-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M164.363,475.093c-19.186-5.851-27.803-3.021-32.165,1.196c-2.833,7.635-5.475,15.751-6.864,22.545c-3,14.667-3.833,31.167-6.166,46.5c-1.317,8.659-4.655,21.356-8.076,31.76c0.04,4.225,5.043,6.953,12.832,10.491c4.602,2.09,11.921,4.052,17.679,4.78c5.512-11.326,14.676-28.423,20.898-41.531c7.833-16.5,20-47.833,22.5-55.5c0.282-0.864,0.568-1.838,0.856-2.886C183.243,483,170.619,477,164.363,475.093z" />
                                                        <path @click="togglePosition('wrist-back-rt')" id="ffb_42"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('wrist-back-rt') }"
                                                            class="wrist-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M574.5,586.25c-0.757-1.922-1.5-4.138-2.229-6.582c-1.643,2.878-6.021,5.151-12.111,7.916c-4.825,2.191-12.635,4.242-18.501,4.877c0.587,1.78,1.59,4.951,2.842,8.288c1.155,3.081,2.127,7.941,2.679,12.28c7.984-5.969,25.61-13.901,37.272-15.479C580.674,595.721,577.034,592.687,574.5,586.25z" />
                                                        <path @click="togglePosition('wrist-back-lt')" id="ffb_43"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('wrist-back-lt') }"
                                                            class="wrist-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M111.091,577.094c-2.637,8.02-5.324,14.679-7.174,17.073c-0.801,1.037-2.903,2.156-5.536,3.241c10.734,1.056,27.465,8.22,36.476,14.186c0.176-2.485,0.76-5.597,3.311-11.76c0.822-1.987,2.008-4.538,3.435-7.469c-5.758-0.728-13.076-2.69-17.679-4.78C116.133,584.047,111.131,581.319,111.091,577.094z" />
                                                        <path @click="togglePosition('hand-back-rt')" id="ffb_44"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('hand-back-rt') }"
                                                            class="hand-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M623,619.25c-2.167-1.833-3.25-5.75-5.166-6.583c-4.294-1.868-5.833-3.5-10.167-5.667c-2.845-1.422-7.706-4.102-16-6.833c-2.291-0.755-4.781-1.438-7.216-2.616c-11.662,1.579-29.288,9.511-37.272,15.479c0.284,2.231,0.459,4.328,0.487,5.97c0.083,4.833,2.75,18,3.25,22.417s0.501,11.75,3.001,17.583s1.5,11.084,3.333,14.084s2.25,6.25,5.167,11.333s5.166,5.583,6.416,2.166s0-8.167-0.833-9.917s-1.917-7.582-2.334-10.416s-1.583-7.583-0.75-9.833s3.167,2.417,3.334,4.5c0.167,2.083,1.416,12.333,2.083,16.333s2.25,14.083,3.417,19.083s4.5,8.584,6.833,7.084s2.75-6.834,2.583-9.084s-1.416-12.499-1.583-15.583s-1.666-15.75-1.916-17.5s2.25-1.583,2.75,0.584c0.5,2.166,2.083,9.583,2.833,13c0.75,3.416,2.916,15.416,3.666,21.666s4.917,10.25,7.5,10.417s3.084-6.667,3.167-9.167s-1-12.5-1.5-15.333s-4.25-24.833-3.167-24.833s3.584,14.75,4.834,21.25s2.75,13,6.667,13.083s3.25-4.833,3.416-12.75s-0.75-13.917-2.333-25.25s-3.333-17.917-4.417-22s-3.166-10.75-2.083-12.583s7.5,1.667,11.333,5.167s10.834,4.5,13.25,2.5S625.167,621.083,623,619.25z" />
                                                        <path @click="togglePosition('hand-back-lt')" id="ffb_45"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('hand-back-lt') }"
                                                            class="hand-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M83.75,602.167c-5.917,1.667-7.083,4.167-11.833,6.417s-9.75,6.167-10.417,7.25s-2.75,2.917-5.167,5.667s-0.833,5.583,1.833,6.417s7.75-0.5,11.25-3.333s6.75-4.667,9.167-5.75C81,617.75,82,619.25,82.25,620.917s-2.583,9.583-4,14s-1.416,6.833-1.916,10.5s-2.584,12.917-3.25,17.667c-0.667,4.75-1.417,14.416-1.5,19.25c-0.083,4.834,0.833,8.75,3.333,9.083s4.584-2,5.334-5.667s2.5-10.084,2.916-13.834c0.417-3.75,2.584-12.666,3.084-14.333s2.084-1.083,1.834,0.351c-0.25,1.434-1,5.482-1.5,8.15c-0.5,2.666-2.417,13.5-3.084,17.166s-1.5,14-1.334,18.167c0.167,4.167,2.834,6,5.167,4.833c2.333-1.167,4.583-6.5,5.333-10.75s2.167-10,3-15.25c0.833-5.25,2.917-15.083,4-18.583c1.083-3.5,2.417-0.917,2.334,0.917c-0.084,1.833-0.834,4.333-1,8.916c-0.167,4.583-1,15.584-1.5,19.834s-1.416,11,1.583,12.166c3,1.166,5.167-2.5,6.417-6.166c1.25-3.666,2.417-12.084,3.417-16.75c1-4.667,2.083-15.334,2.833-18.834s2.083-6.25,2.917-5.667c0.833,0.583,0.75,3.917,0,7.583s-1.667,9.75-2.667,13.5s-3.25,10.083,0,11.417c3.25,1.334,5.583-3.917,7-7.584c1.416-3.667,2.917-6.416,4.083-11c1.167-4.584,1.667-3.375,3.417-12.066c1.75-8.691,1.375-11.309,3.125-21.059s2.708-17.208,3.042-21.208c0.121-1.45,0.09-2.661,0.19-4.074c-9.011-5.966-25.741-13.13-36.476-14.186C93.767,599.309,87.518,601.106,83.75,602.167z" />
                                                        <path @click="togglePosition('hamstring-rt')" id="ffb_46"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('hamstring-rt') }"
                                                            class="hamstring-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M352.216,698.125c0.67,1.323,0.021,1.213-0.049,3.376c-0.083,2.583-0.833,6.832-0.333,16.332s3,33.5,6.166,48.667s3.5,45.5,3.166,59.333c-0.333,13.833-1.832,43.333-2,53c-0.1,5.755,0.215,21.138,0.662,35.071c8.068,8.273,22.294,10.981,36.449,10.093c13.415-0.841,28.718-4.327,41.309-20.48c1.438-8.746,2.679-16.652,3.081-21.016c1-10.833,4.5-31.167,6.5-44.667s9.166-56.5,11.5-71.5c2.334-15,8.333-44.334,9.833-70c0.395-6.763,0.436-13.557,0.238-20.24C439.306,714.63,390.635,733.947,352.216,698.125z" />
                                                        <path @click="togglePosition('hamstring-lt')" id="ffb_47"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('hamstring-lt') }"
                                                            class="hamstring-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M214.291,674.701c-0.029,2.287-0.041,4.48-0.041,6.549c0,17.5,1.75,35.25,3.75,48s13.25,79.25,16,96.25c2.169,13.408,7.448,52.006,11.381,76.551c12.794,17.416,28.61,21.08,42.423,21.946c13.648,0.857,27.359-1.631,35.557-9.223c0.568-15.524,0.902-32.5,0.64-40.274c-0.5-14.833-2.25-56-2.125-67.875s2.625-35,4.25-43.75s4.958-31.457,5.208-41.624c0.25-10.167,0-17-0.167-20c-0.061-1.098-0.042-1.912,0.078-2.55C292.463,734.164,243.449,713.951,214.291,674.701z" />
                                                        <path @click="togglePosition('knee-back-rt')" id="ffb_48"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('knee-back-rt') }"
                                                            class="knee-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M396.277,923.997c-14.155,0.889-28.381-1.82-36.449-10.093c0.304,9.472,0.668,18.275,1.006,22.929c0.833,11.5,5.832,24.167,5.832,40.667c0,3.606-0.085,6.959-0.251,10.211c5.992-5.395,22.928-10.366,35.706-11.734c11.358-1.217,24.285,0.893,30.772,10.977c-0.721-4.93-1.487-9.509-2.06-13.453c-1.5-10.333-0.334-21.167,1.166-34.334c0.895-7.864,3.456-22.682,5.586-35.65C424.995,919.67,409.692,923.156,396.277,923.997z" />
                                                        <path @click="togglePosition('knee-back-lt')" id="ffb_49"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('knee-back-lt') }"
                                                            class="knee-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M287.804,923.997c-13.813-0.866-29.628-4.53-42.423-21.946c1.054,6.575,2.011,12.146,2.786,15.949c3.667,18,2.666,23.833,4.166,33s0.834,17.5-1.666,33.5c-0.191,1.223-0.35,2.636-0.485,4.176c6.072-11.57,19.8-13.982,31.779-12.699c12.366,1.323,28.625,6.021,35.092,11.214c-0.222-4.039-0.335-7.883-0.386-11.357c-0.167-11.5,3.5-22.5,4.833-30.333c0.634-3.727,1.344-16.629,1.86-30.726C315.163,922.366,301.451,924.854,287.804,923.997z" />
                                                        <path @click="togglePosition('calf-rt')" id="ffb_50"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('calf-rt') }"
                                                            class="calf-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M402.121,975.977c-12.778,1.368-29.714,6.339-35.706,11.734c-0.594,11.627-2.289,21.884-5.415,37.122c-4,19.5-2.166,39.5-0.166,53.834s3,38.5,6.166,63.5c0.523,4.132,1.001,8.069,1.438,11.864c4.718,8.662,14.689,13.389,24.103,12.99c8.899-0.377,19.338-2.587,24.836-8.479c3.605-15.573,7.638-32.348,9.79-44.542c4-22.666,5.5-50.667,5.5-59.167s2.166-28.333,2.333-42.333c0.103-8.655-0.94-17.563-2.106-25.547C426.406,976.87,413.479,974.76,402.121,975.977z" />
                                                        <path @click="togglePosition('calf-lt')" id="ffb_51"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('calf-lt') }"
                                                            class="calf-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M250.182,988.676c-1.644,18.618,0.485,58.332,0.485,68.491c0,11,3.166,52.833,8,69.666c2.067,7.199,4.53,18.583,6.868,30.302c5.065,6.955,16.429,9.48,26.006,9.887c9.072,0.384,18.664-3.994,23.572-12.067c0.954-9.137,1.89-17.886,2.387-23.787c1.333-15.833,6.333-57.667,7-66.834s-0.167-34.5-3.5-48c-2.326-9.421-3.433-19.813-3.947-29.143c-6.467-5.192-22.726-9.891-35.092-11.214C269.981,974.693,256.254,977.106,250.182,988.676z" />
                                                        <path @click="togglePosition('ankle-back-rt')" id="ffb_52"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('ankle-back-rt') }"
                                                            class="ankle-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M368.438,1154.031c2.206,19.166,3.257,34.279,2.562,47.636c-0.408,7.827-3.25,15-5.416,22.25c-2.167,7.25-0.167,12.749,1.166,16.666s1.584,7,0.584,11.5s1.25,14.084,1.416,19.084c0.101,3.019,0.028,7.618,1.323,12.31c5.011-8.101,30.008-8.45,35.654,6.138c0.716-0.778,1.365-1.59,1.947-2.401c0.425-6.792,0.573-15.504,0.342-18.777c-0.809-11.434-1.615-18.82,1.506-29.082c-0.119-0.115-0.241-0.226-0.355-0.353c-1.5-1.667-1-7.333-1.333-10.667c-0.333-3.334,0.5-18.833,2.666-36c1.001-7.932,3.781-20.418,6.877-33.791c-5.498,5.892-15.937,8.102-24.836,8.479C383.128,1167.42,373.156,1162.693,368.438,1154.031z" />
                                                        <path @click="togglePosition('ankle-back-lt')" id="ffb_53"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('ankle-back-lt') }"
                                                            class="ankle-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M291.541,1167.021c-9.577-0.406-20.94-2.932-26.006-9.887c3.129,15.681,6.034,31.961,7.465,39.615c2.5,13.375,2.667,35.916,2.083,40c-0.144,1.009-0.375,1.654-0.678,2.092c3.308,10.532,2.482,17.97,1.66,29.594c-0.249,3.515-0.06,13.297,0.44,20.242c0.508,0.56,1.035,1.105,1.598,1.626c4.882-14.596,28.534-15.045,35.094-7.896c1.65-5.945,1.032-11.148,2.053-18.408c1.125-8-0.125-13.125-0.5-16.625s1.875-5.125,3.375-12.125s-1.125-12.875-3-19.625s-2.458-13.625-2.958-22.959c-0.314-5.855,1.34-22.334,2.946-37.712C310.205,1163.027,300.613,1167.405,291.541,1167.021z" />
                                                        <path @click="togglePosition('sole-rt')" id="ffb_54"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('sole-rt') }"
                                                            class="sole-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M370.073,1283.477c0.851,3.08,2.283,6.199,4.761,8.939c6.25,6.916,20.083,3.834,25.833,1.084c1.966-0.94,3.643-2.342,5.06-3.886C400.081,1275.026,375.084,1275.376,370.073,1283.477z" />
                                                        <path @click="togglePosition('sole-lt')" id="ffb_55"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('sole-lt') }"
                                                            class="sole-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M278.103,1290.304c4.011,3.708,9.411,6.354,16.022,6.821c10.625,0.75,16.125-6.125,18.5-12.875c0.22-0.625,0.404-1.236,0.572-1.842C306.637,1275.259,282.985,1275.708,278.103,1290.304z" />
                                                        <path @click="togglePosition('foot-back-rt')" id="ffb_56"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('foot-back-rt') }"
                                                            class="foot-back-rt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M408.017,1268.436c0.231,3.273,0.083,11.985-0.342,18.777c1.638-2.285,2.762-4.545,3.409-5.88c1.334-2.75,9.5-11.333,12.75-14.916s2.499-5.084,2.499-7.084s2-2,2.5-5.333s-1.833-4.833-2.916-5.583c-1.083-0.75-4.084-0.75-4.25-1.417c-0.166-0.667-1.25-1.917-3.167-2.917s-4,0.667-4.917-1.083c-0.847-1.617-2.613-2.247-4.061-3.646C406.401,1249.615,407.208,1257.002,408.017,1268.436z" />
                                                        <path @click="togglePosition('foot-back-lt')" id="ffb_57"
                                                            :class="{ 'pt-active-path': selectedPositions.includes('foot-back-lt') }"
                                                            class="foot-back-lt pt-body-path" fill="transparent"
                                                            stroke="#8C8C8C" vector-effect="non-scaling-stroke"
                                                            d="M276.065,1268.436c0.822-11.624,1.647-19.062-1.66-29.594c-0.924,1.334-2.523,0.714-4.405,2.408c-1.34,1.206-1.583,2.583-3.833,2.667s-4.667,2.25-5.5,3.75s-2.75,0.25-4.917,1.416c-2.167,1.166-3,3.667-2.417,6.25c0.584,2.583,2.334,3.25,2.417,4.917s1,4.25,3.75,7.75s9.25,7.25,12.875,14.625c1.053,2.142,2.442,4.193,4.13,6.053C276.006,1281.732,275.816,1271.95,276.065,1268.436z" />
                                                    </svg>
                                                </template>
                                            </div> <!-- /SVG wrapper -->
                                            <!-- Bottom Buttons -->
                                            <div class="pt-body-overlay-footer">
                                                <button type="button" @click="isImageView = false" class="pt-body-overlay-done">
                                                    Done ✓
                                                </button>
                                                <button type="button" @click="bodyView = (bodyView === 'front' ? 'back' : 'front')" class="pt-body-overlay-flip">
                                                    Other Side
                                                </button>
                                            </div>
                                        </div> <!-- /fullscreen overlay -->
                                    </div> <!-- /body map section -->


                                    <div class="pt-radio-row pt-section-group">
                                        <div class="pt-radio-label-wrap"><label class="pt-radio-main-label">Gender</label></div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="gender" value="Male" class="pt-radio-hidden"
                                                    x-model="selectedGender" required>
                                                <span class="pt-radio-button pt-rounded-left">Male</span>
                                            </label>
                                        </div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="gender" value="Female"
                                                    class="pt-radio-hidden" x-model="selectedGender">
                                                <span class="pt-radio-button pt-rounded-right">Female</span>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="pt-radio-row mt-2 pt-section-group">
                                        <div class="pt-radio-label-wrap"><label class="pt-radio-main-label">Size</label></div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="size" value="Small" class="pt-radio-hidden"
                                                    required>
                                                <span class="pt-radio-button pt-rounded-left">Small
                                                    <br><span class="pt-radio-sublabel">(6 in)</span></span>
                                            </label>
                                        </div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="size" value="Medium" class="pt-radio-hidden">
                                                <span class="pt-radio-button pt-rounded-left pt-rounded-right pt-no-radius">Medium <br><span
                                                        class="pt-radio-sublabel">(6-8 in)</span></span>
                                            </label>
                                        </div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="size" value="Large" class="pt-radio-hidden">
                                                <span class="pt-radio-button pt-rounded-right">Large
                                                    <br><span class="pt-radio-sublabel">(8 in)</span></span>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="pt-radio-row mt-2 pt-section-group">
                                        <div class="pt-radio-label-wrap"><label class="pt-radio-main-label">Color Preference</label></div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="color" value="Black/White"
                                                    class="pt-radio-hidden" required>
                                                <span class="pt-radio-button pt-rounded-left">Black/White</span>
                                            </label>
                                        </div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="color" value="Color" class="pt-radio-hidden">
                                                <span class="pt-radio-button pt-rounded-right">Color</span>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="pt-input-group mt-4">
                                        <div class="pt-floating-label-wrap">
                                            <span class="pt-floating-label">Describe your
                                                tattoo*</span>
                                        </div>
                                        <div class="pt-input-wrap">
                                            <textarea name="tattooDescription" minlength="10" maxlength="5000" rows="3"
                                                required class="pt-input-element"></textarea>
                                        </div>
                                    </div>
                                    <div class="pt-input-group mt-4">
                                        <div class="pt-floating-label-wrap">
                                            <span class="pt-floating-label">Upload Image</span>
                                        </div>
                                        <div class="pt-input-wrap">
                                            <!-- Tattoo Image Input -->
                                            <input type="file" name="tattooImage" accept="image/*"
                                                class="pt-input-element">
                                        </div>
                                    </div>

                                <div class="pt-form-actions" x-show="!isImageView">
                                    <button type="button" @click="step = 1"
                                        class="pt-btn pt-btn-secondary">BACK</button>
                                    <button type="button" @click="if(validateStep('step2')) step = 3"
                                        class="pt-btn pt-btn-primary">NEXT</button>
                                </div>
                            </div>
                        </div>

                        <!-- ===============================
                                                 STEP 3/4: Schedule
                                                 =============================== -->
                        <div x-show="step === 3">
                            <div x-ref="step3" class="pt-form-fields">
                                <div class="pt-step-header">
                                    <h2 class="pt-step-title">Step 3/4</h2>
                                    <p class="pt-step-description">Scheduling</p>
									</div>

                                    <div class="pt-radio-row pt-section-group">
                                        <div class="pt-radio-label-wrap"><label class="pt-radio-main-label">Pick One</label></div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="location" value="Living"
                                                    class="pt-radio-hidden" required>
                                                <span class="pt-radio-button pt-rounded-left">Live
                                                    in Miami</span>
                                            </label>
                                        </div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="location" value="Visiting"
                                                    class="pt-radio-hidden">
                                                <span class="pt-radio-button pt-rounded-right">Visiting
                                                    Miami</span>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="pt-radio-row mt-2 pt-section-group">
                                        <div class="pt-radio-label-wrap"><label class="pt-radio-main-label">How soon did you want to get this done?</label></div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="desiredTiming" value="asap"
                                                    class="pt-radio-hidden" required>
                                                <span class="pt-radio-button pt-rounded-left">ASAP</span>
                                            </label>
                                        </div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="desiredTiming" value="next_week"
                                                    class="pt-radio-hidden">
                                                <span class="pt-radio-button pt-rounded-left pt-rounded-right pt-no-radius">Next week</span>
                                            </label>
                                        </div>
                                        <div class="pt-radio-option">
                                            <label class="pt-radio-container group">
                                                <input type="radio" name="desiredTiming" value="not_in_a_rush"
                                                    class="pt-radio-hidden">
                                                <span class="pt-radio-button pt-rounded-right">Not
                                                    in a rush</span>
                                            </label>
                                        </div>
                                    </div>
									

                                   
                                   
                                    <!-- ── Artist Selection (within Step 3/4) ── -->
                                    <div class="pt-input-group mt-4">
                                        <div class="pt-floating-label-wrap">
                                            <label class="pt-floating-label">Which artist would you like to book with?*</label>
                                        </div>
                                        <div class="pt-input-wrap">
                                            <select
                                                x-model="artistSlug"
                                                :disabled="artistLocked"
                                                class="pt-input-element"
                                                aria-label="Artist selection"
                                                style="width: 100%; display: block;"
                                            >
                                                <option value="">— Select an artist —</option>
                                                                                                    <option value="alex" >Alex</option>
                                                                                                    <option value="dani-luz" >Dani Luz</option>
                                                                                                    <option value="edwin" >Edwin</option>
                                                                                                    <option value="ilay" >Ilay</option>
                                                                                                    <option value="isabela" >Isabela</option>
                                                                                                    <option value="nicole" >Nicole</option>
                                                                                                    <option value="onyx" >Onyx</option>
                                                                                                    <option value="panda" >Panda</option>
                                                                                                    <option value="sophie" >Sophie</option>
                                                                                                <option value="no-preference" >No Preference</option>
                                            </select>
                                        </div>
                                        <p x-show="artistLocked" class="pt-artist-locked-note"
                                           style="margin-top:6px;font-size:13px;color:#888;">
                                            Artist pre-selected from your booking link.
                                        </p>
                                    </div>
                                    <!-- ── End Artist Selection ── -->

                                <div class="pt-form-actions">
                                    <button type="button" @click="step = 2"
                                        class="pt-btn pt-btn-secondary">BACK</button>
                                    <button type="button" @click="if(validateStep('step3')) step = 4"
                                        class="pt-btn pt-btn-primary">NEXT</button>
                                </div>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        </section>
    </div>
</div>

<style>
    /* ========================================
       BOOKING MODAL STYLES
       ======================================== */

    /* Required for Alpine.js initialization state */
    [x-cloak] {
        display: none !important;
    }

    /* Hide global dots, logo, and navigation when booking modal is open */
    body.has-modal-open .global-slider-dots-wrapper,
    body.has-modal-open .logo_wrap,
    body.has-modal-open .main-navigation,
    body.modal-open .global-slider-dots-wrapper,
    body.modal-open .logo_wrap,
    body.modal-open .main-navigation,
    .pt-modal-overlay.pt-modal-open ~ .global-slider-dots-wrapper {
        display: none !important;
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }

    /* ========================================
       MODAL OVERLAY
       ======================================== */
    [x-data="bookingForm()"] .pt-modal-overlay,
    .pt-modal-overlay {
        display: none;
        box-sizing: border-box;
    }

    [x-data="bookingForm()"] .pt-modal-overlay.pt-modal-open,
    .pt-modal-overlay.pt-modal-open {
        display: flex;
        position: fixed !important;
        inset: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        height: 100dvh !important;
        background: rgba(0, 0, 0, 0.94) !important;
        backdrop-filter: blur(16px) !important;
        -webkit-backdrop-filter: blur(16px) !important;
        z-index: 99999999 !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 16px !important;
        padding-top: max(16px, env(safe-area-inset-top, 16px)) !important;
        padding-bottom: max(16px, env(safe-area-inset-bottom, 16px)) !important;
        overflow: hidden !important;
        box-sizing: border-box !important;
    }

    /* ========================================
       MODAL CONTAINER (Fixed Frame within Screen)
       ======================================== */
    .pt-modal-container {
        width: 100% !important;
        max-width: 640px !important;
        height: 86vh !important;
        height: 86dvh !important;
        max-height: 780px !important;
        margin: auto !important;
        background: #0d0d0d !important;
        border: 1px solid rgba(255, 255, 255, 0.15) !important;
        color: #ffffff !important;
        border-radius: 20px !important;
        position: relative !important;
        display: flex;
        flex-direction: column !important;
        overflow: hidden !important;
        box-sizing: border-box !important;
        box-shadow: 0 24px 70px rgba(0, 0, 0, 0.95) !important;
        z-index: 100 !important;
    }

    .pt-modal-inner,
    .pt-modal-right,
    .pt-modal-form {
        width: 100% !important;
        height: 100% !important;
        display: flex;
        flex-direction: column !important;
        overflow: hidden !important;
        min-height: 0 !important;
        position: relative !important;
    }

    /* Only style the ACTIVE step (avoids breaking Alpine display:none) */
    .pt-modal-form > div:not([style*="display: none"]):not([style*="display:none"]) {
        width: 100% !important;
        height: 100% !important;
        display: flex;
        flex-direction: column !important;
        overflow: hidden !important;
        min-height: 0 !important;
    }

    /* Prevent body scroll when modal is open */
    body.modal-open,
    body.has-modal-open {
        overflow: hidden !important;
        touch-action: none;
    }

    /* ========================================
       CLOSE BUTTON (Fixed at Top Right of Modal)
       ======================================== */
    .pt-close-btn[style*="display: none"], [x-cloak].pt-close-btn {
        display: none !important;
    }
    .pt-close-btn {
        position: absolute !important;
        top: 14px !important;
        right: 14px !important;
        background: rgba(255, 255, 255, 0.12) !important;
        color: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, 0.25) !important;
        font-size: 16px !important;
        cursor: pointer !important;
        z-index: 50 !important;
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
        min-height: 36px !important;
        max-width: 36px !important;
        max-height: 36px !important;
        aspect-ratio: 1 / 1 !important;
        display: flex;
        align-items: center !important;
        justify-content: center !important;
        border-radius: 50% !important;
        padding: 0 !important;
        box-sizing: border-box !important;
        transition: background 0.2s, transform 0.2s;
        line-height: 1 !important;
    }

    .pt-close-btn:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: scale(1.08);
    }

    /* ========================================
       SCROLLABLE FORM BODY
       ======================================== */
    .pt-form-fields,
    .pt-form-fields-step1 {
        width: 100% !important;
        height: 100% !important;
        display: flex;
        flex-direction: column !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        -webkit-overflow-scrolling: touch !important;
        min-height: 0 !important;
        padding: 24px 20px 0 !important;
        box-sizing: border-box !important;
    }

    /* Slim, inset scrollbar so it reads as part of the card, not a system chrome bar */
    .pt-form-fields,
    .pt-form-fields-step1 {
        scrollbar-width: thin !important;
        scrollbar-color: rgba(255, 255, 255, 0.18) transparent !important;
    }

    .pt-form-fields::-webkit-scrollbar,
    .pt-form-fields-step1::-webkit-scrollbar {
        width: 10px;
    }

    .pt-form-fields::-webkit-scrollbar-track,
    .pt-form-fields-step1::-webkit-scrollbar-track {
        background: transparent;
    }

    .pt-form-fields::-webkit-scrollbar-thumb,
    .pt-form-fields-step1::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.18);
        border: 3px solid transparent;
        background-clip: content-box;
        border-radius: 999px;
    }

    .pt-form-fields::-webkit-scrollbar-thumb:hover,
    .pt-form-fields-step1::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.32);
        background-clip: content-box;
    }

    .pt-input-group {
        margin-top: 16px;
    }

    .pt-floating-label-wrap {
        margin-bottom: 6px;
    }

    .pt-floating-label {
        font-size: 14px;
        font-weight: 500;
        color: #e2e8f0 !important;
    }

    .pt-input-wrap {
        width: 100%;
    }

    .pt-input-element {
        width: 100% !important;
        padding: 12px 16px !important;
        background: #181818 !important;
        background-color: #181818 !important;
        color: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        border-radius: 8px !important;
        font-size: 15px !important;
        box-sizing: border-box !important;
        transition: border-color 0.2s, background 0.2s !important;
    }

    .pt-input-element:focus {
        outline: none !important;
        border-color: #ff4500 !important;
        background: #222222 !important;
        background-color: #222222 !important;
        color: #ffffff !important;
    }

    .pt-input-element::placeholder {
        color: #64748b !important;
        opacity: 1 !important;
    }

    /* Prevent browser autofill from turning inputs white in personal info */
    .pt-input-element:-webkit-autofill,
    .pt-input-element:-webkit-autofill:hover, 
    .pt-input-element:-webkit-autofill:focus, 
    .pt-input-element:-webkit-autofill:active {
        -webkit-box-shadow: 0 0 0 1000px #181818 inset !important;
        -webkit-text-fill-color: #ffffff !important;
        caret-color: #ffffff !important;
        transition: background-color 5000s ease-in-out 0s !important;
    }

    input[type="file"].pt-input-element {
        padding: 12px;
        font-size: 13px;
        color: #cbd5e1;
        cursor: pointer;
    }

    textarea.pt-input-element {
        resize: none;
        min-height: 80px;
    }

    select.pt-input-element {
        cursor: pointer;
        background-color: #181818;
        color: #ffffff;
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23ffffff' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        padding-right: 36px;
    }

    select.pt-input-element option {
        padding: 8px;
        background-color: #181818;
        color: #ffffff;
    }

    /* ========================================
       STEP HEADERS & TYPOGRAPHY
       ======================================== */
    .pt-step-header {
        text-align: center !important;
        margin-bottom: 16px !important;
        position: sticky !important;
        top: -24px !important;
        background: #0d0d0d !important;
        z-index: 10 !important;
        padding-top: 6px !important;
        padding-bottom: 8px !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
    }

    .pt-step-title {
        font-size: 16px;
        font-weight: 800;
        margin-bottom: 4px;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #ffffff !important;
    }

    .pt-step-subtitle {
        margin-bottom: 16px;
        font-size: 14px;
        color: #cbd5e1 !important;
    }

    .pt-step-description {
        margin-bottom: 12px;
        font-size: 15px;
        color: #cbd5e1 !important;
        font-weight: 600;
    }

    .pt-step-instruction {
        font-weight: 700;
        margin-bottom: 18px;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #ffffff !important;
    }

    /* ========================================
       STYLE GRID (STEP 1)
       ======================================== */
    .pt-style-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
        margin-bottom: 12px;
    }

    .pt-style-card {
        position: relative;
        cursor: pointer;
        border: 1px solid rgba(255, 255, 255, 0.15);
        background: #141414;
        border-radius: 10px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        transition: border-color 0.2s, transform 0.2s;
    }

    .pt-style-card:hover {
        border-color: #ff4500;
        transform: translateY(-2px);
    }

    .pt-style-card input[type="checkbox"] {
        position: absolute;
        top: 8px;
        right: 8px;
        width: 18px;
        height: 18px;
        cursor: pointer;
        z-index: 2;
        accent-color: #ff4500;
    }

    .pt-style-card img {
        width: 100%;
        height: 120px;
        object-fit: cover;
        display: block;
    }

    .pt-style-label {
        padding: 8px 4px;
        font-size: 11px;
        font-weight: 600;
        text-align: center;
        background: #141414 !important;
        color: #ffffff !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .pt-something-different {
        display: inline-flex;
        align-items: center;
        cursor: pointer;
        justify-content: center;
        margin-top: 10px;
        color: #ffffff !important;
    }

    .pt-something-different input {
        margin-right: 8px;
        width: 16px;
        height: 16px;
        accent-color: #ff4500;
    }

    .pt-something-different span {
        font-size: 13px;
        color: #e2e8f0 !important;
    }

    /* ========================================
       RADIO BUTTONS
       ======================================== */
    .pt-radio-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 16px;
    }

    .pt-radio-label-wrap {
        width: 100%;
    }

    .pt-radio-main-label {
        font-size: 14px;
        font-weight: 600;
        color: #ffffff !important;
    }

    .pt-radio-option {
        flex: 1;
        min-width: 80px;
    }

    .pt-radio-container {
        display: block;
        cursor: pointer;
    }

    .pt-radio-hidden {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
    }

    .pt-radio-button {
        display: block;
        padding: 12px 16px;
        background: #181818;
        border: 1px solid rgba(255, 255, 255, 0.15);
        color: #f1f5f9 !important;
        text-align: center;
        font-size: 13px;
        transition: all 0.2s;
    }

    .pt-radio-button:hover {
        background: #252525;
        color: #ffffff !important;
    }

    .pt-radio-hidden:checked + .pt-radio-button {
        background: #ff4500 !important;
        color: #ffffff !important;
        border-color: #ff4500 !important;
        font-weight: 600;
    }

    .pt-rounded-left {
        border-radius: 6px 0 0 6px;
    }

    .pt-rounded-right {
        border-radius: 0 6px 6px 0;
    }

    .pt-radio-hidden:checked + .pt-radio-button.pt-rounded-left,
    .pt-radio-hidden:checked + .pt-radio-button.pt-rounded-right,
    .pt-radio-hidden:checked + .pt-radio-button[style*="border-radius: 0"] {
        border-radius: 0;
    }

    .pt-radio-sublabel {
        font-size: 10px;
        display: block;
        color: #94a3b8 !important;
    }

    .pt-hidden-label {
        opacity: 0;
    }

    .pt-no-radius {
        border-radius: 0 !important;
    }

    /* ========================================
       SECTION GROUPING
       ======================================== */
    .pt-section-group {
        padding: 16px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.12);
    }

    .pt-section-group:last-of-type {
        border-bottom: none;
    }

    .pt-section-group .pt-radio-label-wrap {
        margin-bottom: 12px;
    }

    .pt-section-group .pt-radio-main-label {
        font-size: 14px;
        font-weight: 600;
        color: #ffffff !important;
        display: block;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* ========================================
       ARTIST ADD-ONS
       ======================================== */
    .pt-artist-addons {
        background: #141414;
        padding: 16px;
        border-radius: 12px;
        border: 1px solid rgba(255, 255, 255, 0.15);
    }

    .pt-addon-option {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px;
        margin-bottom: 8px;
        background: #1c1c1c;
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        width: 100%;
        box-sizing: border-box;
    }

    .pt-addon-option:hover {
        background: #242424;
        border-color: rgba(255, 255, 255, 0.25);
    }

    .pt-addon-checkbox {
        width: 18px;
        height: 18px;
        margin-top: 2px;
        cursor: pointer;
        accent-color: #ff4500;
    }

    .pt-addon-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .pt-addon-name {
        font-weight: 600;
        font-size: 14px;
        color: #ffffff !important;
    }

    .pt-addon-desc {
        font-size: 13px;
        color: #94a3b8 !important;
    }

    .pt-addon-price {
        font-weight: 700;
        color: #ff4500 !important;
        font-size: 14px;
    }

    /* ========================================
       BODY MAP (STEP 2)
       ======================================== */
    .pt-body-map-section {
        text-align: center;
        margin-top: 16px;
    }

    .pt-body-map-label {
        font-size: 13px;
        color: #ffffff !important;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .pt-body-view-selector {
        display: flex;
        justify-content: center;
        gap: 16px;
        margin: 12px 0;
    }

    .pt-body-view-option {
        cursor: pointer;
        padding: 4px;
        transition: 0.2s;
        border: 2px solid transparent;
        opacity: 0.7;
        border-radius: 8px;
    }

    .pt-body-view-option.pt-active-view {
        border-color: #ff4901;
        opacity: 1;
    }

    .pt-body-view-option img {
        height: 180px;
    }

    .pt-body-view-label {
        font-size: 11px;
        color: #cbd5e1 !important;
        display: block;
        margin-top: 4px;
    }

    }

    .pt-radio-hidden {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
    }

    .pt-radio-button {
        display: block;
        padding: 12px 16px;
        background: #181818;
        border: 1px solid rgba(255, 255, 255, 0.15);
        color: #f1f5f9 !important;
        text-align: center;
        font-size: 13px;
        transition: all 0.2s;
    }

    .pt-radio-button:hover {
        background: #252525;
        color: #ffffff !important;
    }

    .pt-radio-hidden:checked + .pt-radio-button {
        background: #ff4500 !important;
        color: #ffffff !important;
        border-color: #ff4500 !important;
        font-weight: 600;
    }

    .pt-rounded-left {
        border-radius: 6px 0 0 6px;
    }

    .pt-rounded-right {
        border-radius: 0 6px 6px 0;
    }

    .pt-radio-hidden:checked + .pt-radio-button.pt-rounded-left,
    .pt-radio-hidden:checked + .pt-radio-button.pt-rounded-right,
    .pt-radio-hidden:checked + .pt-radio-button[style*="border-radius: 0"] {
        border-radius: 0;
    }

    .pt-radio-sublabel {
        font-size: 10px;
        display: block;
        color: #94a3b8 !important;
    }

    .pt-hidden-label {
        opacity: 0;
    }

    .pt-no-radius {
        border-radius: 0 !important;
    }

    /* ========================================
       SECTION GROUPING
       ======================================== */
    .pt-section-group {
        padding: 16px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.12);
    }

    .pt-section-group:last-of-type {
        border-bottom: none;
    }

    .pt-section-group .pt-radio-label-wrap {
        margin-bottom: 12px;
    }

    .pt-section-group .pt-radio-main-label {
        font-size: 14px;
        font-weight: 600;
        color: #ffffff !important;
        display: block;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* ========================================
       ARTIST ADD-ONS
       ======================================== */
    .pt-artist-addons {
        background: #141414;
        padding: 16px;
        border-radius: 12px;
        border: 1px solid rgba(255, 255, 255, 0.15);
    }

    .pt-addon-option {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px;
        margin-bottom: 8px;
        background: #1c1c1c;
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        width: 100%;
        box-sizing: border-box;
    }

    .pt-addon-option:hover {
        background: #242424;
        border-color: rgba(255, 255, 255, 0.25);
    }

    .pt-addon-checkbox {
        width: 18px;
        height: 18px;
        margin-top: 2px;
        cursor: pointer;
        accent-color: #ff4500;
    }

    .pt-addon-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .pt-addon-name {
        font-weight: 600;
        font-size: 14px;
        color: #ffffff !important;
    }

    .pt-addon-desc {
        font-size: 13px;
        color: #94a3b8 !important;
    }

    .pt-addon-price {
        font-weight: 700;
        color: #ff4500 !important;
        font-size: 14px;
    }

    /* ========================================
       BODY MAP (STEP 2)
       ======================================== */
    .pt-body-map-section {
        text-align: center;
        margin-top: 16px;
    }

    .pt-body-map-label {
        font-size: 13px;
        color: #ffffff !important;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .pt-body-view-selector {
        display: flex;
        justify-content: center;
        gap: 16px;
        margin: 12px 0;
    }

    .pt-body-view-option {
        cursor: pointer;
        padding: 4px;
        transition: 0.2s;
        border: 2px solid transparent;
        opacity: 0.7;
        border-radius: 8px;
    }

    .pt-body-view-option.pt-active-view {
        border-color: #ff4901;
        opacity: 1;
    }

    .pt-body-view-option img {
        height: 180px;
}

    .pt-body-view-label {
        font-size: 11px;
        color: #cbd5e1 !important;
        display: block;
        margin-top: 4px;
    }

    /* Body Map Overlay - Inside Modal */
    .pt-body-overlay[style*="display: none"], [x-cloak].pt-body-overlay {
        display: none !important;
    }
    .pt-body-overlay {
        position: fixed !important;
        /* --pt-vh / --pt-vt are the visual viewport (set in init). 100dvh is the fallback. */
        top: var(--pt-vt, 0px) !important;
        left: 0 !important;
        right: 0 !important;
        bottom: auto !important;
        width: 100% !important;
        max-width: 100% !important;
        height: var(--pt-vh, 100dvh) !important;
        max-height: var(--pt-vh, 100dvh) !important;
        background: #0d0d0d !important;
        z-index: 999999999 !important;
        display: flex;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: flex-start !important;
        /* Nothing scrolls: the body map shrinks so header and footer always fit. */
        overflow: hidden !important;
        padding: 12px !important;
        padding-bottom: max(12px, env(safe-area-inset-bottom, 12px)) !important;
        box-sizing: border-box !important;
    }


    /* Toast — fixed to the bottom of the viewport so validation errors are visible
       wherever the user is in the form (they press Next at the bottom). */
    .pt-toast {
        position: fixed !important;
        left: 50% !important;
        transform: translateX(-50%) !important;
        bottom: calc(16px + env(safe-area-inset-bottom, 0px)) !important;
        width: calc(100% - 32px) !important;
        max-width: 420px !important;
        z-index: 9999999999 !important;
        padding: 12px 16px !important;
        border-radius: 8px !important;
        font-size: 14px !important;
        font-weight: 600 !important;
        line-height: 1.35 !important;
        text-align: center !important;
        white-space: pre-line !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.45) !important;
        box-sizing: border-box !important;
        /* It can sit over the Next button — taps must still reach it. */
        pointer-events: none !important;
    }

    .pt-toast-error {
        background: #ff4500 !important;
        color: #ffffff !important;
        border: 1px solid #ff4500 !important;
    }

    .pt-toast-success {
        background: #111111 !important;
        color: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, 0.25) !important;
    }

    /* The fixed site header (z-index 10000) painted over this overlay and cropped the
       Front/Back/Male/Female row. The overlay is fullscreen, so take the header out. */
    body.pt-body-overlay-open header,
    body.pt-body-overlay-open #menu-toggle {
        display: none !important;
    }

    html.pt-body-overlay-open,
    body.pt-body-overlay-open {
        overflow: hidden !important;
        touch-action: none !important;
        overscroll-behavior: none !important;
    }

    .pt-body-overlay {
        padding-top: max(12px, env(safe-area-inset-top, 12px)) !important;
        overscroll-behavior: contain !important;
    }


    .pt-body-overlay-header {
        width: 100% !important;
        max-width: 380px !important;
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        margin: 0 auto 8px !important;
        flex-shrink: 0 !important;
        box-sizing: border-box !important;
    }

    .pt-body-overlay-title {
        color: #ffffff !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        letter-spacing: 0.5px !important;
        margin: 0 !important;
        text-align: center !important;
        flex: 1 !important;
        text-transform: uppercase !important;
    }

    .pt-body-overlay-x {
        background: rgba(255, 255, 255, 0.12) !important;
        border: 1px solid rgba(255, 255, 255, 0.25) !important;
        color: #ffffff !important;
        font-size: 14px !important;
        cursor: pointer !important;
        width: 32px !important;
        height: 32px !important;
        min-width: 32px !important;
        min-height: 32px !important;
        max-width: 32px !important;
        max-height: 32px !important;
        aspect-ratio: 1 / 1 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        border-radius: 50% !important;
        padding: 0 !important;
        line-height: 1 !important;
        flex-shrink: 0 !important;
        box-sizing: border-box !important;
        margin-left: 6px !important;
    }

    .pt-body-overlay-x:hover {
        background: rgba(255, 255, 255, 0.3) !important;
    }

    .pt-body-overlay-bar {
        width: 100% !important;
        max-width: 380px !important;
        display: flex;
        flex-direction: column !important;
        align-items: center !important;
        gap: 6px !important;
        margin: 0 auto 8px !important;
        flex-shrink: 0 !important;
        box-sizing: border-box !important;
    }

    .pt-body-overlay-grid {
        width: 100% !important;
        display: grid !important;
        grid-template-columns: repeat(4, 1fr) !important;
        gap: 6px !important;
        box-sizing: border-box !important;
    }

    .pt-body-overlay-btn {
        width: 100% !important;
        background: #222222 !important;
        color: #cbd5e1 !important;
        border: 1px solid rgba(255, 255, 255, 0.15) !important;
        padding: 7px 2px !important;
        border-radius: 6px !important;
        cursor: pointer !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.3px !important;
        text-align: center !important;
        box-sizing: border-box !important;
        transition: all 0.2s !important;
    }

    .pt-body-overlay-btn.pt-active-btn {
        background: #ff4500 !important;
        color: #ffffff !important;
        border-color: #ff4500 !important;
    }

    /* Four buttons across is too cramped on a phone — two rows of two. */
    @media (max-width: 640px) {
        .pt-body-overlay-grid {
            grid-template-columns: repeat(2, 1fr) !important;
        }
        .pt-body-overlay-btn {
            padding: 10px 4px !important;
            font-size: 12px !important;
        }
    }

    .pt-body-overlay-status {
        color: rgba(255, 255, 255, 0.7) !important;
        font-size: 11px !important;
        text-align: center !important;
        padding: 2px 4px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        max-width: 100% !important;
    }

    .pt-svg-wrapper {
        width: 100% !important;
        max-width: 380px !important;
        margin: 0 auto !important;
        flex: 1 1 0 !important;
        min-height: 0 !important;
        overflow: hidden !important;
        display: flex;
        align-items: center !important;
        justify-content: center !important;
        box-sizing: border-box !important;
    }

    .pt-body-map-svg {
        width: auto !important;
        max-width: 100% !important;
        height: 100% !important;
        max-height: 100% !important;
        display: block !important;
        object-fit: contain !important;
    }

    .pt-body-overlay-footer {
        width: 100% !important;
        flex: 0 0 auto !important;
        max-width: 380px !important;
        display: grid !important;
        grid-template-columns: 1fr 1fr !important;
        gap: 8px !important;
        margin: 8px auto 0 !important;
        flex-shrink: 0 !important;
        box-sizing: border-box !important;
    }

    .pt-body-overlay-done {
        width: 100% !important;
        background: #ff4500 !important;
        color: #ffffff !important;
        border: none !important;
        padding: 10px 14px !important;
        border-radius: 6px !important;
        font-weight: 700 !important;
        cursor: pointer !important;
        font-size: 12px !important;
        letter-spacing: 0.5px !important;
        text-transform: uppercase !important;
        text-align: center !important;
        box-sizing: border-box !important;
        transition: all 0.2s !important;
    }

    .pt-body-overlay-done:hover {
        background: #e63d00 !important;
        transform: translateY(-1px) !important;
    }

    .pt-body-overlay-flip {
        width: 100% !important;
        background: #252525 !important;
        color: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        padding: 10px 14px !important;
        border-radius: 6px !important;
        font-weight: 700 !important;
        cursor: pointer !important;
        font-size: 12px !important;
        letter-spacing: 0.5px !important;
        text-transform: uppercase !important;
        text-align: center !important;
        box-sizing: border-box !important;
        transition: all 0.2s !important;
    }

    .pt-body-overlay-flip:hover {
        background: #333333 !important;
    }

    /* Mobile fix: the overlay could end up taller than the visible area (iOS toolbars),
       cropping the footer buttons with no way to reach them. Cap it to the small viewport
       and let the overlay itself scroll as a fallback. */
    .pt-body-overlay {
        height: var(--pt-vh, 100svh) !important;
        max-height: 100svh !important;
        overflow-x: hidden !important;
        overflow-y: auto !important;
        -webkit-overflow-scrolling: touch !important;
        touch-action: pan-y !important;
    }

    .pt-body-overlay .pt-svg-wrapper {
        min-height: 220px !important;
    }

    .pt-body-path {
        cursor: pointer;
        transition: all 0.2s;
    }

    .pt-body-path:hover {
        fill: #ff4901 !important;
        opacity: 0.3;
    }

    .pt-active-path {
        fill: #ff4901 !important;
        opacity: 0.5 !important;
    }

    /* ========================================
       STICKY FORM ACTIONS (FOOTER)
       ======================================== */
    .pt-form-actions[style*="display: none"], [x-cloak].pt-form-actions {
        display: none !important;
    }
    .pt-form-actions {
        margin-top: auto !important;
        position: sticky !important;
        bottom: 0 !important;
        /* soft fade instead of a hard rule, so scrolling content dissolves into the footer */
        background: linear-gradient(180deg,
            rgba(13, 13, 13, 0) 0,
            rgba(13, 13, 13, 0.85) 22px,
            #0d0d0d 36px,
            #0d0d0d 100%) !important;
        border-top: none !important;
        z-index: 30 !important;
        display: flex;
        justify-content: space-between !important;
        gap: 12px !important;
        width: 100% !important;
        padding: 40px 0 20px !important;
        box-sizing: border-box !important;
        flex-shrink: 0 !important;
    }

    .pt-form-actions-centered {
        justify-content: center !important;
    }

    .pt-btn {
        padding: 14px 28px;
        border-radius: 8px;
        border: none;
        font-weight: 700;
        cursor: pointer;
        font-size: 14px;
        letter-spacing: 0.5px;
        transition: all 0.2s;
        flex: 1;
        text-align: center;
        box-sizing: border-box;
    }

    .pt-btn-primary {
        background: #ff4500;
        color: #ffffff;
    }

    .pt-btn-primary:hover {
        background: #e63d00;
        transform: translateY(-1px);
    }

    .pt-btn-primary:disabled {
        background: #444444;
        color: #888888;
        cursor: not-allowed;
        transform: none;
    }

    .pt-btn-secondary {
        background: #252525;
        border: 1px solid rgba(255, 255, 255, 0.15);
        color: #ffffff;
    }

    .pt-btn-secondary:hover {
        background: #353535;
        border-color: rgba(255, 255, 255, 0.3);
    }

    .pt-btn-wide {
        padding: 14px 48px;
        max-width: 320px;
    }

    .pt-btn-black {
        background-color: #000000;
    }

    /* ========================================
       THANK YOU STEP STYLES
       ======================================== */
    .pt-thank-you-step {
        padding: 60px 20px;
        text-align: center;
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .pt-thank-you-title {
        font-size: 32px;
        font-weight: 700;
        color: #ffffff !important;
        margin-bottom: 16px;
        animation: pt-fade-in 0.6s ease-out 0.2s both;
    }

    .pt-thank-you-message {
        font-size: 18px;
        color: rgba(255, 255, 255, 0.85) !important;
        margin-bottom: 12px;
        line-height: 1.6;
        animation: pt-fade-in 0.6s ease-out 0.4s both;
    }

    .pt-thank-you-submessage {
        font-size: 14px;
        color: rgba(255, 255, 255, 0.6) !important;
        line-height: 1.6;
        animation: pt-fade-in 0.6s ease-out 0.6s both;
    }

    @keyframes pt-scale-in {
        from { transform: scale(0); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }

    @keyframes pt-fade-in {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* ========================================
       RESPONSIVE MEDIA QUERIES
       ======================================== */
    @media (max-width: 768px) {
        .pt-modal-overlay.pt-modal-open {
            padding: 12px !important;
            padding-top: max(12px, env(safe-area-inset-top, 12px)) !important;
            padding-bottom: max(12px, env(safe-area-inset-bottom, 12px)) !important;
        }

        .pt-modal-container {
            max-width: 100% !important;
            height: 92vh !important;
            height: 92dvh !important;
            max-height: 92dvh !important;
            border-radius: 16px !important;
            margin: auto !important;
        }

        .pt-form-fields,
        .pt-form-fields-step1 {
            padding: 20px 16px 0 !important;
        }

        /* Style grid becomes 2 columns on mobile/tablet */
        .pt-style-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
        }

        .pt-style-card img {
            height: 110px;
        }

        .pt-radio-option {
            min-width: 60px;
        }

        .pt-radio-button {
            padding: 10px 12px;
            font-size: 12px;
        }

        .pt-form-actions[style*="display: none"], [x-cloak].pt-form-actions {
        display: none !important;
    }
    .pt-form-actions {
            padding: 32px 0 16px !important;
            margin-top: auto !important;
        }
    }

    @media (max-width: 480px) {
        .pt-step-title {
            font-size: 16px !important;
            color: #ffffff !important;
        }

        .pt-step-subtitle {
            font-size: 13px !important;
            color: #cbd5e1 !important;
        }

        .pt-step-description {
            font-size: 15px !important;
            color: #cbd5e1 !important;
            font-weight: 600;
        }

        .pt-step-instruction {
            font-size: 12px !important;
            color: #ffffff !important;
        }

        .pt-radio-main-label {
            font-size: 14px !important;
            color: #ffffff !important;
        }

        .pt-section-group .pt-radio-main-label {
            font-size: 14px !important;
            color: #ffffff !important;
        }

        .pt-floating-label {
            font-size: 13px !important;
            color: #e2e8f0 !important;
        }

        .pt-radio-button {
            font-size: 13px !important;
            padding: 12px 10px !important;
        }

        .pt-style-label {
            font-size: 11px !important;
            padding: 6px 2px !important;
            color: #ffffff !important;
            background: #141414 !important;
        }

        .pt-style-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 6px;
        }

        .pt-style-card img {
            height: 100px;
        }

        .pt-body-view-option img {
            height: 160px;
        }

        .pt-close-btn {
            top: 10px;
            right: 10px;
            width: 30px;
            height: 30px;
            font-size: 16px;
        }
    }
</style>
</div>
