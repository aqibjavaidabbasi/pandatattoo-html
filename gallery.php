<?php
require __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/contentful.php';
require_once __DIR__ . '/inc/sanitize.php';

$PAGE = [
    'title'      => html_entity_decode('Gallery &#8211; Panda Tattoo', ENT_QUOTES, 'UTF-8'),
    'body_class' => 'wp-singular page-template page-template-templates page-template-work page-template-templateswork-php page page-id-14 wp-custom-logo wp-embed-responsive wp-theme-studio wp-child-theme-studio-child no-sidebar excerpt-image-top',
    'css'        => null,
];

include __DIR__ . '/inc/head.php';
include __DIR__ . '/inc/header.php';

// Public roster only (Resident, then Guest); Ashley and anyone else not listed are dropped.
$artists = cf_roster_filter(cf_artists(['limit' => 50, 'order' => 'fields.artistName']));
$artists_data = [];
foreach ($artists as $artist) {
    if (!empty($artist['portfolio_images']) || !empty($artist['profile_picture'])) {
        $cover_img = !empty($artist['profile_picture'])
            ? $artist['profile_picture']
            : (!empty($artist['portfolio_images'][0]['url']) ? $artist['portfolio_images'][0]['url'] : '');

        $artists_data[] = [
            'name'      => $artist['name'],
            'slug'      => $artist['slug'],
            'group'     => $artist['group'] ?? '',
            'bio'       => !empty($artist['bio']) ? $artist['bio'] : '',
            'cover_img' => $cover_img,
            'images'    => !empty($artist['portfolio_images']) ? $artist['portfolio_images'] : [],
        ];
    }
}

// Ariana's portfolio order (client request): a balanced mix of placements and styles, studio /
// behind-the-scenes shots near the end, her personal photo last. Contentful asset IDs; anything
// not listed (e.g. a future upload) keeps its Contentful order, ahead of the closing photo.
$portfolio_order = [
    'ariana' => [
        'lead' => ['3mESHKrfAbZ3BAqIDqWcHR', '2w6Ut475Bc5SUSQLFe84Ez', '2nu6OmAwx9KE6eLysTvGA0', '5vvLS7KCdQqERgFbEPgJxG',
                   '3thxZyrFLs9XjxIgb524O9', '6gmUswrw7kHrI8RuMcXFNT', '37NAUe6FA7QtEhWt6ZSXcm', '3FJ2vPkIqdbbBbePOq44tx',
                   '6TswDyeoUDXqlPpVEn7wxg', '4JQJIXfkTH5ZfxFlHgcQ5f', '1cCj2DtupdfPZ6XBzOyWBS', '5QmZf9WOg6iHbWKZYfTfdm',
                   '6JUZq6f36C5kIgz5As92dX', '4cu89AiYdlXt2uKhceXEuc', '2P9saIE8XcLZbH2KOdDjyZ', '67gnvNJPLO7nqsqjfIhDGt',
                   '4Z4vPtW2mL4RfG4iMI3dr3', '67gChvxFlG6WdwwKEBV4Ww', '2WbO7WWqNPdiX2RKEUM2JW', '5LnrjK8rHhYfHY8fs19c6h',
                   '2A2tqaIKde4OKEBiMiwJt4', '7ajcPvIy6jQoyfTQRCD9nz', '7izygcAQ4L9sDlBpX7niwN'],
        'last' => ['33eKL7c9LT5sCk0hyzFMfI'],
    ],
];
foreach ($artists_data as &$ad) {
    if (empty($portfolio_order[$ad['slug']])) continue;
    $lead = array_flip($portfolio_order[$ad['slug']]['lead']);
    $last = array_flip($portfolio_order[$ad['slug']]['last']);
    $rank = static fn (array $img): int => isset($lead[$img['id'] ?? '']) ? $lead[$img['id']]
        : (isset($last[$img['id'] ?? '']) ? 2000 + $last[$img['id']] : 1000);
    usort($ad['images'], static fn ($a, $b) => $rank($a) <=> $rank($b)); // stable in PHP 8
}
unset($ad);

$contentful_image_url = static function (string $url, array $params = []): string {
    if ($url === '') return '';
    $query = http_build_query(array_merge(['fm' => 'webp', 'q' => 80], $params));
    return $url . (str_contains($url, '?') ? '&' : '?') . $query;
};
$attr_url = static fn (?string $url): string => str_replace('&amp;', '&#038;', eu($url));

$featured_works = [
    ['title' => 'Panda Tattoo 5', 'file' => 'Tatu-Panda-Tattoos-19-1.jpg', 'src' => 'Tatu-Panda-Tattoos-19-1-768x960.jpg', 'srcset' => ['Tatu-Panda-Tattoos-19-1-768x960.jpg 768w', 'Tatu-Panda-Tattoos-19-1-240x300.jpg 240w', 'Tatu-Panda-Tattoos-19-1-819x1024.jpg 819w', 'Tatu-Panda-Tattoos-19-1.jpg 1080w']],
    ['title' => 'Panda Tattoo 4', 'file' => 'Tatu-Panda-Tattoos-17-1.jpg', 'src' => 'Tatu-Panda-Tattoos-17-1-768x960.jpg', 'srcset' => ['Tatu-Panda-Tattoos-17-1-768x960.jpg 768w', 'Tatu-Panda-Tattoos-17-1-240x300.jpg 240w', 'Tatu-Panda-Tattoos-17-1-819x1024.jpg 819w', 'Tatu-Panda-Tattoos-17-1.jpg 1080w']],
    ['title' => 'Panda Tattoo 3', 'file' => 'Tatu-Panda-Tattoos-7-1.jpg', 'src' => 'Tatu-Panda-Tattoos-7-1-768x960.jpg', 'srcset' => ['Tatu-Panda-Tattoos-7-1-768x960.jpg 768w', 'Tatu-Panda-Tattoos-7-1-240x300.jpg 240w', 'Tatu-Panda-Tattoos-7-1-819x1024.jpg 819w', 'Tatu-Panda-Tattoos-7-1.jpg 1080w']],
    ['title' => 'Panda Tattoo 2', 'file' => 'Tatu-Panda-Tattoos-2-1.jpg', 'src' => 'Tatu-Panda-Tattoos-2-1-768x960.jpg', 'srcset' => ['Tatu-Panda-Tattoos-2-1-768x960.jpg 768w', 'Tatu-Panda-Tattoos-2-1-240x300.jpg 240w', 'Tatu-Panda-Tattoos-2-1-819x1024.jpg 819w', 'Tatu-Panda-Tattoos-2-1.jpg 1080w']],
    ['title' => 'Panda Tattoo 1', 'file' => 'Tatu-Panda-Tattoos-11-1.jpg', 'src' => 'Tatu-Panda-Tattoos-11-1-768x960.jpg', 'srcset' => ['Tatu-Panda-Tattoos-11-1-768x960.jpg 768w', 'Tatu-Panda-Tattoos-11-1-240x300.jpg 240w', 'Tatu-Panda-Tattoos-11-1-819x1024.jpg 819w', 'Tatu-Panda-Tattoos-11-1.jpg 1080w']],
];
// Featured Work: the first two portfolio images from every artist on the roster. The local
// Panda-only list above stays as the fallback when Contentful returns nothing.
$cms_featured = [];
foreach ($artists_data as $a) {
    $n = 0;
    foreach ($a['images'] as $img) {
        if (empty($img['url'])) continue;
        $n++;
        $cms_featured[] = ['title' => $a['name'] . ' - Tattoo Artwork ' . $n, 'cms_url' => $img['url'], 'artist' => trim($a['name']), 'group' => $a['group']];
        if ($n === 2) break;
    }
}
if (!empty($cms_featured)) $featured_works = $cms_featured;
$has_featured = !empty($featured_works);
?>

<!-- Fancybox 5 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css">
<link rel="stylesheet" href="<?= asset('/assets/css/pages/gallery.css') ?>" media="all">


<div class="main_work_layout">
    
    <!-- Top Hero Section -->
    <div class="hd-gallery-hero">
        <div class="hd-gallery-eyebrow">Panda Tattoo Studio</div>
        <h1 class="hd-gallery-title">Gallery</h1>
        <p class="hd-gallery-subtitle">Explore signature artwork and portfolio pieces crafted by our resident artists.</p>

        <!-- Horizontal Artist Filter Navigation Pills -->
        <?php if (!empty($artists_data)): ?>
            <div class="hd-artist-nav-wrap">
                <div class="hd-artist-nav-list">
                    <a href="#all" class="hd-nav-pill is-active" data-artist-target="all">
                        <span>All Artists</span>
                        <span class="hd-nav-pill-count">(<?= count($artists_data) ?>)</span>
                    </a>
                    
                    <?php if ($has_featured): ?>
                        <a href="#featured" class="hd-nav-pill" data-artist-target="featured">
                            <span>Featured Work</span>
                            <span class="hd-nav-pill-count">(<?= count($featured_works) ?>)</span>
                        </a>
                    <?php endif; ?>

                    <?php foreach ($artists_data as $artist): ?>
                        <a href="#<?= e($artist['slug']) ?>" class="hd-nav-pill" data-artist-target="<?= e($artist['slug']) ?>">
                            <span><?= e($artist['name']) ?></span>
                            <?php if (!empty($artist['images'])): ?>
                                <span class="hd-nav-pill-count">(<?= count($artist['images']) ?>)</span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="hd-gallery-container">

        <!-- ====================================================
             VIEW 1: ALL ARTISTS OVERVIEW GRID
             (Exact Home Page Section 2 Card Design)
             ==================================================== -->
        <div id="view-all-artists" class="hd-artists-overview-wrap">
            <div class="hd-artists-overview-grid">
                <?php foreach ($artists_data as $artist): ?>
                    <?php
                    $artist_slug = $artist['slug'];
                    $artist_name = $artist['name'];
                    $artist_img_url = $artist['cover_img'];
                    $piece_count = count($artist['images']);
                    if (empty($artist_img_url)) {
                        continue;
                    }
                    ?>
                    <div class="artist-vertical-card-link" data-select-artist="<?= e($artist_slug) ?>" role="button" tabindex="0" aria-label="View <?= e($artist_name) ?> Gallery">
                        <div class="artist-vertical-card">
                            <div class="artist-vertical-image">
                                <img src="<?= $attr_url($artist_img_url) ?>" alt="<?= e($artist_name) ?>" loading="lazy">
                                <?php if ($piece_count > 0): ?>
                                    <span class="artist-vertical-badge"><?= $piece_count ?> Works</span>
                                <?php endif; ?>
                            </div>
                            <div class="artist-vertical-name">
                                <span><?= e($artist_name) ?></span>
                                <span class="artist-vertical-cta-text">
                                    View Portfolio &rarr;
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ====================================================
             VIEW 2: FEATURED STUDIO WORK (If Present in WP)
             ==================================================== -->
        <?php if ($has_featured): ?>
            <div id="view-artist-featured" class="hd-single-artist-wrap">
                <div class="hd-artist-profile-header">
                    <button class="hd-back-all-btn" data-back-all aria-label="Back to all artists">
                        &larr; All Artists
                    </button>
                    <div class="hd-artist-profile-center">
                        <div class="hd-artist-profile-meta">
                            <h2>Featured Studio Work</h2>
                            <span><?= count($featured_works) ?> Pieces in Collection</span>
                        </div>
                    </div>
                    <div x-data>
                        <button @click="$dispatch('open-booking-modal')" class="hd-artist-book-btn" aria-label="Book Appointment">
                            Book Appointment
                        </button>
                    </div>
                </div>

                <div class="hd-artwork-grid">
                    <?php foreach ($featured_works as $work): ?>
                        <?php if (isset($work['cms_url'])): ?>
                            <?php
                            $fw_full   = $contentful_image_url($work['cms_url'], ['w' => 2000, 'fit' => 'scale']);
                            $fw_src    = $contentful_image_url($work['cms_url'], ['w' => 800, 'h' => 1000, 'fit' => 'thumb', 'f' => 'center']);
                            $fw_srcset = implode(', ', array_map(
                                fn ($w, $h) => $attr_url($contentful_image_url($work['cms_url'], ['w' => $w, 'h' => $h, 'fit' => 'thumb', 'f' => 'center'])) . ' ' . $w . 'w',
                                [480, 768, 1200], [600, 960, 1500]
                            ));
                            ?>
                            <a data-fancybox="gallery-featured" data-caption="<?= e('Work by ' . $work['artist']) ?>" href="<?= $attr_url($fw_full) ?>" class="hd-artwork-card" aria-label="<?= e($work['title']) ?>">
                                <img src="<?= $attr_url($fw_src) ?>" srcset="<?= $fw_srcset ?>" sizes="(max-width: 600px) 50vw, (max-width: 1024px) 33vw, 25vw" alt="<?= e($work['title']) ?>" loading="lazy" decoding="async">
                                <div class="hd-artwork-artist">
                                    <span class="hd-artwork-artist-name"><?= e($work['artist']) ?></span>
                                    <?php if ($work['group'] !== ''): ?><span class="hd-artwork-artist-role"><?= $work['group'] === 'guest' ? 'Guest Artist' : 'Resident Artist' ?></span><?php endif; ?>
                                </div>
                                <div class="hd-artwork-overlay">
                                    <div class="hd-zoom-icon-badge">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="11" y1="8" x2="11" y2="14"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg>
                                    </div>
                                </div>
                            </a>
                        <?php else: ?>
                        <?php $srcset = implode(', ', array_map(static fn ($item) => url('/assets/img/' . $item), $work['srcset'])); ?>
                        <a data-fancybox="gallery-featured" href="<?= base_url() ?>/assets/img/<?= e($work['file']) ?>" class="hd-artwork-card" aria-label="<?= e($work['title']) ?>">
                            <img width="768" height="960" src="<?= base_url() ?>/assets/img/<?= e($work['src']) ?>" class="attachment-medium_large size-medium_large" alt="<?= e($work['title']) ?>" loading="lazy" decoding="async" sizes="auto, (max-width: 600px) 50vw, (max-width: 1024px) 33vw, 25vw" srcset="<?= e($srcset) ?>" />                            <div class="hd-artwork-overlay">
                                <div class="hd-zoom-icon-badge">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="11" y1="8" x2="11" y2="14"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg>
                                </div>
                            </div>
                        </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- ====================================================
             VIEW 3: INDIVIDUAL ARTIST GALLERIES
             (Only the active artist is visible on selection)
             ==================================================== -->
        <?php if (!empty($artists_data)): ?>
            <?php foreach ($artists_data as $artist): ?>
                <div id="view-artist-<?= e($artist['slug']) ?>" class="hd-single-artist-wrap">
                    
                    <!-- Artist Profile Bar -->
                    <div class="hd-artist-profile-header">
                        <button class="hd-back-all-btn" data-back-all aria-label="Back to all artists">
                            &larr; All Artists
                        </button>
                        <div class="hd-artist-profile-center">
                            <?php if (!empty($artist['cover_img'])): ?>
                                <div class="hd-artist-avatar-thumb">
                                    <img src="<?= $attr_url($artist['cover_img']) ?>" alt="<?= e($artist['name']) ?>" loading="lazy">
                                </div>
                            <?php endif; ?>
                            <div class="hd-artist-profile-meta">
                                <h2><?= e($artist['name']) ?></h2>
                                <span><?= count($artist['images']) ?> Pieces in Portfolio</span>
                            </div>
                        </div>
                        <?php
                        // Same entry point as the /<slug> vanity URLs: the booking page resolves the
                        // artist server-side and locks the field, and the link stays shareable.
                        $book_slug = wp_sanitize_key($artist['slug']);
                        $book_id   = cf_artist_map()[$book_slug] ?? '';
                        $book_url  = route('/booking/?artist=' . rawurlencode($book_slug)
                            . ($book_id !== '' ? '&artistId=' . rawurlencode($book_id) : ''));
                        ?>
                        <div>
                            <a href="<?= e($book_url) ?>" class="hd-artist-book-btn" aria-label="Book with <?= e($artist['name']) ?>">
                                Book With <?= e(explode(' ', trim($artist['name']))[0]) ?>
                            </a>
                        </div>
                    </div>

                    <!-- Selected Artist Artworks Grid (NO SLIDER) -->
                    <div class="hd-artwork-grid">
                        <?php
                        $count = 1;
                        foreach ($artist['images'] as $img):
                            if (empty($img['url'])) continue;
                            $img_original = $img['url'];
                            $img_full = $contentful_image_url($img_original, [
                                'w' => 2000,
                                'fit' => 'scale'
                            ]);
                            $img_src = $contentful_image_url($img_original, [
                                'w' => 800,
                                'h' => 1000,
                                'fit' => 'thumb',
                                'f' => 'center'
                            ]);
                            $img_srcset = implode(', ', [
                                $attr_url($contentful_image_url($img_original, [
                                    'w' => 480,
                                    'h' => 600,
                                    'fit' => 'thumb',
                                    'f' => 'center'
                                ])) . ' 480w',
                                $attr_url($contentful_image_url($img_original, [
                                    'w' => 768,
                                    'h' => 960,
                                    'fit' => 'thumb',
                                    'f' => 'center'
                                ])) . ' 768w',
                                $attr_url($contentful_image_url($img_original, [
                                    'w' => 1200,
                                    'h' => 1500,
                                    'fit' => 'thumb',
                                    'f' => 'center'
                                ])) . ' 1200w'
                            ]);
                            $img_alt = !empty($img['alt']) ? $img['alt'] : $artist['name'] . ' - Tattoo Artwork ' . $count;
                        ?>
                            <a data-fancybox="gallery-<?= e($artist['slug']) ?>" href="<?= $attr_url($img_full) ?>" class="hd-artwork-card" aria-label="<?= e($img_alt) ?>">
                                <img
                                    src="<?= $attr_url($img_src) ?>"
                                    srcset="<?= $img_srcset ?>"
                                    sizes="(max-width: 600px) 50vw, (max-width: 1024px) 33vw, 25vw"
                                    alt="<?= e($img_alt) ?>"
                                    loading="lazy"
                                    decoding="async"
                                >
                                <div class="hd-artwork-overlay">
                                    <div class="hd-zoom-icon-badge">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="11" y1="8" x2="11" y2="14"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg>
                                    </div>
                                </div>
                            </a>
                        <?php
                            $count++;
                        endforeach;
                        ?>
                    </div>

                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </div>

</div>

<!-- Exact Home Page Style Fixed Bottom Book Appointment CTA -->
<div class="artist-section-cta-fixed">
    <a href="<?= e(route('/booking/')) ?>" data-booking-cta class="ghl-booking-btn button" aria-label="Book Appointment">
        <span class="button-content">Book Appointment</span>
    </a>
</div>

<!-- Modal Structure for Booking -->
<div id="ghlBookingModal" class="ghl-modal">
    <div class="ghl-modal-content">
        <span class="ghl-close">&times;</span>
        <iframe src="https://link.smartwebsite360.com/widget/booking/oHN0M6e18FAfLByWox01"
            style="width: 100%; border: none; overflow: hidden; height: 600px;" scrolling="no"
            id="oHN0M6e18FAfLByWox01_1753171389626">
        </iframe>
        <script src="https://link.smartwebsite360.com/js/form_embed.js" type="text/javascript"></script>
    </div>
</div>


<?php include __DIR__ . '/inc/booking-modal.php'; ?>
	    </div><!-- #content -->
		
<?php include __DIR__ . '/inc/footer.php'; ?>

<!-- Fancybox Lightbox Script -->
<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Initialize Fancybox v5
        if (typeof Fancybox !== 'undefined') {
            Fancybox.bind('[data-fancybox]', {
                Thumbs: {
                    autoStart: true,
                },
                Toolbar: {
                    display: {
                        left: ["infobar"],
                        middle: [],
                        right: ["iterateZoom", "close"],
                    },
                },
                on: {
                    "init": () => {
                        document.body.classList.add('has-fancybox');
                    },
                    "ready": () => {
                        document.body.classList.add('has-fancybox');
                    },
                    "destroy": () => {
                        document.body.classList.remove('has-fancybox');
                    },
                    "close": () => {
                        document.body.classList.remove('has-fancybox');
                    }
                }
            });
        }

        // The floating CTA follows the artist on screen, reusing that artist's own booking
        // link so the URL is built in one place (the PHP above).
        const bookingCta = document.querySelector('[data-booking-cta]');
        const bookingCtaDefault = bookingCta ? bookingCta.getAttribute('href') : '';

        function syncBookingCta(slug) {
            if (!bookingCta) return;
            const link = slug && slug !== 'all'
                ? document.querySelector('#view-artist-' + slug + ' a.hd-artist-book-btn')
                : null;
            bookingCta.setAttribute('href', link ? link.getAttribute('href') : bookingCtaDefault);
            bookingCta.setAttribute('aria-label', link ? link.getAttribute('aria-label') : 'Book Appointment');
        }

        const overviewView = document.getElementById('view-all-artists');
        const singleArtistViews = document.querySelectorAll('.hd-single-artist-wrap');
        const navPills = document.querySelectorAll('.hd-nav-pill');
        const galleryContainer = document.querySelector('.main_work_layout');

        // Function to activate a specific artist view
        function showArtist(targetSlug, updateUrl = true) {
            if (!targetSlug || targetSlug === 'all') {
                // Show all artists overview
                if (overviewView) overviewView.style.display = 'block';
                singleArtistViews.forEach(v => v.classList.remove('is-visible'));

                // Update active pill
                navPills.forEach(pill => {
                    if (pill.getAttribute('data-artist-target') === 'all') {
                        pill.classList.add('is-active');
                    } else {
                        pill.classList.remove('is-active');
                    }
                });

                if (updateUrl && window.location.hash !== '#all') {
                    history.pushState(null, null, window.location.pathname);
                }
            } else {
                const targetView = document.getElementById('view-artist-' + targetSlug);
                if (targetView) {
                    // Hide overview and hide other artists
                    if (overviewView) overviewView.style.display = 'none';
                    singleArtistViews.forEach(v => v.classList.remove('is-visible'));

                    // Show selected artist only
                    targetView.classList.add('is-visible');

                    // Update active pill
                    navPills.forEach(pill => {
                        if (pill.getAttribute('data-artist-target') === targetSlug) {
                            pill.classList.add('is-active');
                        } else {
                            pill.classList.remove('is-active');
                        }
                    });

                    if (updateUrl) {
                        history.pushState(null, null, '#' + targetSlug);
                    }
                }
            }

            syncBookingCta(targetSlug);

            // Scroll smoothly to gallery top if user is down the page
            if (window.scrollY > 200) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }

        // Click on Navigation Pills
        navPills.forEach(pill => {
            pill.addEventListener('click', function(e) {
                e.preventDefault();
                const target = this.getAttribute('data-artist-target');
                showArtist(target, true);
            });
        });

        // Click on Artist Overview Cards
        document.querySelectorAll('[data-select-artist]').forEach(card => {
            card.addEventListener('click', function(e) {
                e.preventDefault();
                const slug = this.getAttribute('data-select-artist');
                showArtist(slug, true);
            });
            // Enter key accessibility
            card.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    const slug = this.getAttribute('data-select-artist');
                    showArtist(slug, true);
                }
            });
        });

        // Click on Back to All Artists buttons
        document.querySelectorAll('[data-back-all]').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                showArtist('all', true);
            });
        });

        // Handle initial hash on page load (e.g. /gallery/#artist-slug from homepage)
        function checkHash() {
            const rawHash = window.location.hash.replace('#', '').trim();
            if (rawHash && rawHash !== 'all') {
                const targetView = document.getElementById('view-artist-' + rawHash);
                if (targetView) {
                    showArtist(rawHash, false);
                }
            } else {
                showArtist('all', false);
            }
        }

        checkHash();

        // Listen for browser Back/Forward buttons
        window.addEventListener('popstate', function() {
            checkHash();
        });
    });
</script>
