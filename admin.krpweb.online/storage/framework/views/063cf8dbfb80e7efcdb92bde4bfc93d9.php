<form class="form ml-2" id="website-social-form" action="<?php echo e($isCreate ? route('websites.store') : route('websites.update', $website->id)); ?>" method="post" onsubmit="return false;">
    <?php echo csrf_field(); ?>
    <?php if(!$isCreate): ?>
        <?php echo method_field('POST'); ?>
    <?php endif; ?>
    <?php if($isCreate): ?>
        <input type="hidden" name="customer_id" value="<?php echo e($customerId ?? ''); ?>">
    <?php endif; ?>
    <input type="hidden" name="domain" value="<?php echo e(!$isCreate ? $website->domain : ''); ?>">
    <input type="hidden" name="template_id" value="<?php echo e(!$isCreate ? $website->template_id : ''); ?>">
    <div class="form-body">
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="social_facebook">Facebook</label>
                    <div class="d-flex align-items-center">
                        <input type="url" id="social_facebook" name="social_media_links[facebook][url]" class="form-control" placeholder="https://facebook.com/..." value="<?php echo e(!$isCreate && isset($website->social_media_links['facebook']['url']) ? $website->social_media_links['facebook']['url'] : (!$isCreate && isset($website->social_media_links['facebook']) && is_string($website->social_media_links['facebook']) ? $website->social_media_links['facebook'] : '')); ?>">
                        <div class="form-check ml-3">
                            <input class="form-check-input" type="checkbox" name="social_media_links[facebook][active]" id="social_facebook_active" value="1" <?php echo e(!$isCreate && isset($website->social_media_links['facebook']['active']) && $website->social_media_links['facebook']['active'] ? 'checked' : (!$isCreate && isset($website->social_media_links['facebook']) && is_string($website->social_media_links['facebook']) && $website->social_media_links['facebook'] ? 'checked' : '')); ?>>
                            <label class="form-check-label" for="social_facebook_active"><?php echo e(__('menu.active')); ?></label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="social_twitter">Twitter</label>
                    <div class="d-flex align-items-center">
                        <input type="url" id="social_twitter" name="social_media_links[twitter][url]" class="form-control" placeholder="https://twitter.com/..." value="<?php echo e(!$isCreate && isset($website->social_media_links['twitter']['url']) ? $website->social_media_links['twitter']['url'] : (!$isCreate && isset($website->social_media_links['twitter']) && is_string($website->social_media_links['twitter']) ? $website->social_media_links['twitter'] : '')); ?>">
                        <div class="form-check ml-3">
                            <input class="form-check-input" type="checkbox" name="social_media_links[twitter][active]" id="social_twitter_active" value="1" <?php echo e(!$isCreate && isset($website->social_media_links['twitter']['active']) && $website->social_media_links['twitter']['active'] ? 'checked' : (!$isCreate && isset($website->social_media_links['twitter']) && is_string($website->social_media_links['twitter']) && $website->social_media_links['twitter'] ? 'checked' : '')); ?>>
                            <label class="form-check-label" for="social_twitter_active">Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="social_instagram">Instagram</label>
                    <div class="d-flex align-items-center">
                        <input type="url" id="social_instagram" name="social_media_links[instagram][url]" class="form-control" placeholder="https://instagram.com/..." value="<?php echo e(!$isCreate && isset($website->social_media_links['instagram']['url']) ? $website->social_media_links['instagram']['url'] : (!$isCreate && isset($website->social_media_links['instagram']) && is_string($website->social_media_links['instagram']) ? $website->social_media_links['instagram'] : '')); ?>">
                        <div class="form-check ml-3">
                            <input class="form-check-input" type="checkbox" name="social_media_links[instagram][active]" id="social_instagram_active" value="1" <?php echo e(!$isCreate && isset($website->social_media_links['instagram']['active']) && $website->social_media_links['instagram']['active'] ? 'checked' : (!$isCreate && isset($website->social_media_links['instagram']) && is_string($website->social_media_links['instagram']) && $website->social_media_links['instagram'] ? 'checked' : '')); ?>>
                            <label class="form-check-label" for="social_instagram_active">Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="social_linkedin">LinkedIn</label>
                    <div class="d-flex align-items-center">
                        <input type="url" id="social_linkedin" name="social_media_links[linkedin][url]" class="form-control" placeholder="https://linkedin.com/..." value="<?php echo e(!$isCreate && isset($website->social_media_links['linkedin']['url']) ? $website->social_media_links['linkedin']['url'] : (!$isCreate && isset($website->social_media_links['linkedin']) && is_string($website->social_media_links['linkedin']) ? $website->social_media_links['linkedin'] : '')); ?>">
                        <div class="form-check ml-3">
                            <input class="form-check-input" type="checkbox" name="social_media_links[linkedin][active]" id="social_linkedin_active" value="1" <?php echo e(!$isCreate && isset($website->social_media_links['linkedin']['active']) && $website->social_media_links['linkedin']['active'] ? 'checked' : (!$isCreate && isset($website->social_media_links['linkedin']) && is_string($website->social_media_links['linkedin']) && $website->social_media_links['linkedin'] ? 'checked' : '')); ?>>
                            <label class="form-check-label" for="social_linkedin_active">Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="social_youtube">YouTube</label>
                    <div class="d-flex align-items-center">
                        <input type="url" id="social_youtube" name="social_media_links[youtube][url]" class="form-control" placeholder="https://youtube.com/..." value="<?php echo e(!$isCreate && isset($website->social_media_links['youtube']['url']) ? $website->social_media_links['youtube']['url'] : (!$isCreate && isset($website->social_media_links['youtube']) && is_string($website->social_media_links['youtube']) ? $website->social_media_links['youtube'] : '')); ?>">
                        <div class="form-check ml-3">
                            <input class="form-check-input" type="checkbox" name="social_media_links[youtube][active]" id="social_youtube_active" value="1" <?php echo e(!$isCreate && isset($website->social_media_links['youtube']['active']) && $website->social_media_links['youtube']['active'] ? 'checked' : (!$isCreate && isset($website->social_media_links['youtube']) && is_string($website->social_media_links['youtube']) && $website->social_media_links['youtube'] ? 'checked' : '')); ?>>
                            <label class="form-check-label" for="social_youtube_active">Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="social_pinterest">Pinterest</label>
                    <div class="d-flex align-items-center">
                        <input type="url" id="social_pinterest" name="social_media_links[pinterest][url]" class="form-control" placeholder="https://pinterest.com/..." value="<?php echo e(!$isCreate && isset($website->social_media_links['pinterest']['url']) ? $website->social_media_links['pinterest']['url'] : (!$isCreate && isset($website->social_media_links['pinterest']) && is_string($website->social_media_links['pinterest']) ? $website->social_media_links['pinterest'] : '')); ?>">
                        <div class="form-check ml-3">
                            <input class="form-check-input" type="checkbox" name="social_media_links[pinterest][active]" id="social_pinterest_active" value="1" <?php echo e(!$isCreate && isset($website->social_media_links['pinterest']['active']) && $website->social_media_links['pinterest']['active'] ? 'checked' : (!$isCreate && isset($website->social_media_links['pinterest']) && is_string($website->social_media_links['pinterest']) && $website->social_media_links['pinterest'] ? 'checked' : '')); ?>>
                            <label class="form-check-label" for="social_pinterest_active">Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="social_tiktok">TikTok</label>
                    <div class="d-flex align-items-center">
                        <input type="url" id="social_tiktok" name="social_media_links[tiktok][url]" class="form-control" placeholder="https://tiktok.com/..." value="<?php echo e(!$isCreate && isset($website->social_media_links['tiktok']['url']) ? $website->social_media_links['tiktok']['url'] : (!$isCreate && isset($website->social_media_links['tiktok']) && is_string($website->social_media_links['tiktok']) ? $website->social_media_links['tiktok'] : '')); ?>">
                        <div class="form-check ml-3">
                            <input class="form-check-input" type="checkbox" name="social_media_links[tiktok][active]" id="social_tiktok_active" value="1" <?php echo e(!$isCreate && isset($website->social_media_links['tiktok']['active']) && $website->social_media_links['tiktok']['active'] ? 'checked' : (!$isCreate && isset($website->social_media_links['tiktok']) && is_string($website->social_media_links['tiktok']) && $website->social_media_links['tiktok'] ? 'checked' : '')); ?>>
                            <label class="form-check-label" for="social_tiktok_active">Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="social_snapchat">Snapchat</label>
                    <div class="d-flex align-items-center">
                        <input type="url" id="social_snapchat" name="social_media_links[snapchat][url]" class="form-control" placeholder="https://snapchat.com/..." value="<?php echo e(!$isCreate && isset($website->social_media_links['snapchat']['url']) ? $website->social_media_links['snapchat']['url'] : (!$isCreate && isset($website->social_media_links['snapchat']) && is_string($website->social_media_links['snapchat']) ? $website->social_media_links['snapchat'] : '')); ?>">
                        <div class="form-check ml-3">
                            <input class="form-check-input" type="checkbox" name="social_media_links[snapchat][active]" id="social_snapchat_active" value="1" <?php echo e(!$isCreate && isset($website->social_media_links['snapchat']['active']) && $website->social_media_links['snapchat']['active'] ? 'checked' : (!$isCreate && isset($website->social_media_links['snapchat']) && is_string($website->social_media_links['snapchat']) && $website->social_media_links['snapchat'] ? 'checked' : '')); ?>>
                            <label class="form-check-label" for="social_snapchat_active">Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="social_whatsapp">WhatsApp</label>
                    <div class="d-flex align-items-center">
                        <input type="text" id="social_whatsapp" name="social_media_links[whatsapp][url]" class="form-control" placeholder="+90 555 123 4567" value="<?php echo e(!$isCreate && isset($website->social_media_links['whatsapp']['url']) ? $website->social_media_links['whatsapp']['url'] : (!$isCreate && isset($website->social_media_links['whatsapp']) && is_string($website->social_media_links['whatsapp']) ? $website->social_media_links['whatsapp'] : '')); ?>">
                        <div class="form-check ml-3">
                            <input class="form-check-input" type="checkbox" name="social_media_links[whatsapp][active]" id="social_whatsapp_active" value="1" <?php echo e(!$isCreate && isset($website->social_media_links['whatsapp']['active']) && $website->social_media_links['whatsapp']['active'] ? 'checked' : (!$isCreate && isset($website->social_media_links['whatsapp']) && is_string($website->social_media_links['whatsapp']) && $website->social_media_links['whatsapp'] ? 'checked' : '')); ?>>
                            <label class="form-check-label" for="social_whatsapp_active">Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="social_telegram">Telegram</label>
                    <div class="d-flex align-items-center">
                        <input type="text" id="social_telegram" name="social_media_links[telegram][url]" class="form-control" placeholder="@username" value="<?php echo e(!$isCreate && isset($website->social_media_links['telegram']['url']) ? $website->social_media_links['telegram']['url'] : (!$isCreate && isset($website->social_media_links['telegram']) && is_string($website->social_media_links['telegram']) ? $website->social_media_links['telegram'] : '')); ?>">
                        <div class="form-check ml-3">
                            <input class="form-check-input" type="checkbox" name="social_media_links[telegram][active]" id="social_telegram_active" value="1" <?php echo e(!$isCreate && isset($website->social_media_links['telegram']['active']) && $website->social_media_links['telegram']['active'] ? 'checked' : (!$isCreate && isset($website->social_media_links['telegram']) && is_string($website->social_media_links['telegram']) && $website->social_media_links['telegram'] ? 'checked' : '')); ?>>
                            <label class="form-check-label" for="social_telegram_active">Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="social_spotify">Spotify</label>
                    <div class="d-flex align-items-center">
                        <input type="url" id="social_spotify" name="social_media_links[spotify][url]" class="form-control" placeholder="https://open.spotify.com/..." value="<?php echo e(!$isCreate && isset($website->social_media_links['spotify']['url']) ? $website->social_media_links['spotify']['url'] : (!$isCreate && isset($website->social_media_links['spotify']) && is_string($website->social_media_links['spotify']) ? $website->social_media_links['spotify'] : '')); ?>">
                        <div class="form-check ml-3">
                            <input class="form-check-input" type="checkbox" name="social_media_links[spotify][active]" id="social_spotify_active" value="1" <?php echo e(!$isCreate && isset($website->social_media_links['spotify']['active']) && $website->social_media_links['spotify']['active'] ? 'checked' : (!$isCreate && isset($website->social_media_links['spotify']) && is_string($website->social_media_links['spotify']) && $website->social_media_links['spotify'] ? 'checked' : '')); ?>>
                            <label class="form-check-label" for="social_spotify_active">Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="social_apple_music">Apple Music</label>
                    <div class="d-flex align-items-center">
                        <input type="url" id="social_apple_music" name="social_media_links[apple_music][url]" class="form-control" placeholder="https://music.apple.com/..." value="<?php echo e(!$isCreate && isset($website->social_media_links['apple_music']['url']) ? $website->social_media_links['apple_music']['url'] : (!$isCreate && isset($website->social_media_links['apple_music']) && is_string($website->social_media_links['apple_music']) ? $website->social_media_links['apple_music'] : '')); ?>">
                        <div class="form-check ml-3">
                            <input class="form-check-input" type="checkbox" name="social_media_links[apple_music][active]" id="social_apple_music_active" value="1" <?php echo e(!$isCreate && isset($website->social_media_links['apple_music']['active']) && $website->social_media_links['apple_music']['active'] ? 'checked' : (!$isCreate && isset($website->social_media_links['apple_music']) && is_string($website->social_media_links['apple_music']) && $website->social_media_links['apple_music'] ? 'checked' : '')); ?>>
                            <label class="form-check-label" for="social_apple_music_active">Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
        <button type="button" id="save-social-btn" class="btn btn-primary" onclick="saveWebsiteSocial()">
            <i class="icon-check2" id="save-social-icon"></i>
            <span id="save-social-text"><?php echo e(__('menu.save')); ?></span>
            <span id="save-social-loading" style="display: none;">
                <i class="fa fa-spinner fa-spin"></i> <?php echo e(__('profile.saving')); ?>

            </span>
        </button>
    </div>
</form>

<?php if($submit ?? false && ($submit == 1)): ?>
<?php else: ?>
<script src="<?php echo e(url('/assets/js/saveV3.js')); ?>" type="text/javascript"></script>
<?php endif; ?>
<script>
    function saveWebsiteSocial() {
        // Butonu disabled yap ve loading göster
        $('#save-social-btn').prop('disabled', true);
        $('#save-social-icon').hide();
        $('#save-social-text').hide();
        $('#save-social-loading').show();

        if (typeof save === 'undefined') {
            console.error('save fonksiyonu yüklenmemiş');
            resetSocialButton();
            return;
        }

        var formData = new FormData(document.getElementById('website-social-form'));

        // Checkbox değerlerini düzgün gönder
        var checkboxes = ['social_facebook_active', 'social_twitter_active', 'social_instagram_active',
                         'social_linkedin_active', 'social_youtube_active', 'social_pinterest_active',
                         'social_tiktok_active', 'social_snapchat_active', 'social_whatsapp_active',
                         'social_telegram_active', 'social_spotify_active', 'social_apple_music_active'];

        checkboxes.forEach(function(checkboxId) {
            if (!$('#' + checkboxId).is(':checked')) {
                var name = $('#' + checkboxId).attr('name');
                formData.set(name, '0');
            }
        });


        save(formData, '<?php echo e(route('websites.update', $website->id)); ?>', '', 'save-social-btn', '').then(function() {
            resetSocialButton();
        }).catch(function() {
            resetSocialButton();
        });

    }

    function resetSocialButton() {
        $('#save-social-btn').prop('disabled', false);
        $('#save-social-icon').show();
        $('#save-social-text').show();
        $('#save-social-loading').hide();
    }
</script>

<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/websites/tabs/social.blade.php ENDPATH**/ ?>