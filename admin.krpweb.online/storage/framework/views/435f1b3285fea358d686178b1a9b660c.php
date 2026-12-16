<style>
  .navbar-header {
    min-height: 70px;
    display: flex;
    align-items: center;
  }
  .brand-logo {
    max-height: 50px;
    max-width: 150px;
    transition: max-width 0.3s ease, max-height 0.3s ease;
  }
  /* Menü daraltıldığında (icon toggle tıklandığında) logo icon boyutuna küçülsün */
  body.menu-collapsed .brand-logo {
    max-width: 28px;
    max-height: 28px;
  }
  #customer_id, #website_id {
    margin-top: 10px;
  }
  /* Navbar avatar büyütülmüş; badge sağ alt köşede, sayı ortada */
  .navbar .dropdown-user .avatar-wrap {
    position: relative;
    display: inline-block;
  }
  .navbar .dropdown-user .avatar-wrap .avatar {
    width: 44px;
    height: 44px;
    display: block;
  }
  .navbar .dropdown-user .avatar-wrap .avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
  }
  .navbar .dropdown-user .avatar-wrap .unread-badge {
    position: absolute;
    bottom: -2px;
    right: -2px;
    min-width: 22px;
    height: 22px;
    padding: 0 6px;
    background-color: #d32f2f;
    color: #fff;
    font-size: 12px;
    font-weight: 600;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
  }
  /* Dropdown gelen kutusu sayısı: kırmızı yuvarlak, beyaz yazı */
  .nav-inbox-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 20px;
    height: 20px;
    padding: 0 5px;
    background-color: #d32f2f;
    color: #fff;
    font-size: 11px;
    font-weight: 600;
    border-radius: 50%;
    line-height: 1;
    float: right;
  }
  /* Bildirim dropdown: scroll yok, yükseklik içeriğe göre (tema .list-group max-height'ını eziyoruz) */
  .header-navbar .navbar-container ul.nav li.dropdown-notification .dropdown-menu.dropdown-menu-media {
    max-height: none !important;
    overflow: visible !important;
  }
  .header-navbar .navbar-container ul.nav li.dropdown-notification .dropdown-menu .notifications-list {
    max-height: none !important;
    overflow: visible !important;
  }
  /* Sağ üst toast bildirim: görünür, bir süre sonra kaybolur */
  #toast-notify-container {
    position: fixed;
    top: 70px;
    right: 20px;
    z-index: 9999;
    pointer-events: none;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 8px;
  }
  #toast-notify-container .toast-notify-item {
    pointer-events: auto;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    padding: 12px 16px;
    min-width: 280px;
    max-width: 360px;
    border-left: 4px solid #2196F3;
    animation: toast-notify-in 0.35s ease;
  }
  #toast-notify-container .toast-notify-item.toast-notify-success { border-left-color: #4CAF50; }
  #toast-notify-container .toast-notify-item.toast-notify-warning { border-left-color: #FF9800; }
  #toast-notify-container .toast-notify-item.toast-notify-danger { border-left-color: #f44336; }
  #toast-notify-container .toast-notify-item.toast-notify-hide {
    animation: toast-notify-out 0.3s ease forwards;
  }
  @keyframes toast-notify-in {
    from { opacity: 0; transform: translateX(100%); }
    to { opacity: 1; transform: translateX(0); }
  }
  @keyframes toast-notify-out {
    to { opacity: 0; transform: translateX(100%); }
  }
  #toast-notify-container .toast-notify-title { font-weight: 600; margin-bottom: 4px; }
  #toast-notify-container .toast-notify-message { font-size: 13px; color: #666; }
  #toast-notify-container .toast-notify-time { font-size: 11px; color: #999; margin-top: 4px; }
  /* Mobil: yan menü (sol panel) için sağ üst hamburger; header dar 240px taşmasını önle */
  @media (max-width: 767.98px) {
    .header-navbar .navbar-header {
      padding-left: 0;
    }
    .vertical-overlay-menu .navbar .navbar-header {
      width: 100%;
      max-width: 100%;
      float: none;
      padding-left: 0;
    }
    .krp-mobile-nav-header {
      display: flex !important;
      flex-wrap: nowrap;
      align-items: center;
      justify-content: space-between;
      width: 100%;
      flex-direction: row;
    }
    .krp-mobile-nav-header > .nav-item.krp-nav-logo {
      flex: 0 1 auto;
      min-width: 0;
      margin-right: auto;
    }
    .krp-mobile-nav-header .krp-nav-logo .navbar-brand {
      margin-left: 0 !important;
      padding-left: 0 !important;
      display: inline-flex;
      align-items: center;
    }
    .krp-mobile-nav-header .krp-nav-logo .brand-logo {
      margin-left: 0;
      display: block;
    }
    .krp-mobile-nav-header .krp-mobile-menu-btn {
      margin-left: 0;
    }
    .krp-mobile-nav-header .krp-mobile-menu-btn .nav-link {
      padding: 10px 12px;
      color: rgba(255, 255, 255, 0.92);
    }
    .krp-mobile-nav-header .krp-mobile-menu-btn .nav-link i {
      font-size: 1.75rem;
      line-height: 1;
    }
    /* site seçimi ve dil: mobilde genişliği %30 azalt (200px→140px, 120px→84px) */
    #website_id {
      min-width: 0 !important;
      max-width: 140px;
      width: 100%;
      box-sizing: border-box;
    }
    #language-dropdown {
      min-width: 0 !important;
      max-width: 84px;
      width: auto;
      box-sizing: border-box;
      padding: 0.25rem 0.4rem;
      font-size: 0.8rem;
      line-height: 1.25;
      white-space: normal;
      text-align: center;
    }
  }
</style>
<nav class="header-navbar navbar navbar-with-menu navbar-fixed-top navbar-semi-dark navbar-shadow" style="background-color: #1D2B36;" >
    <div class="navbar-wrapper" >
      <div class="navbar-header navbar-semi-dark">
        <ul class="nav navbar-nav krp-mobile-nav-header">
     <li class="nav-item krp-nav-logo"><a href="<?php echo e(route('dashboard')); ?>" class="navbar-brand nav-link">

            <img alt="branding logo" src="<?php echo e(url('/images/krp00-logo.png')); ?>"
             data-expand="<?php echo e(url('/images/krp00-logo.png')); ?>" style="max-width: 150px"
             data-collapse="<?php echo e(url('/images/krp00-logo.png')); ?>"  class="brand-logo">
            </a>
            </li>
          
          <li class="nav-item hidden-md-up krp-mobile-menu-btn">
            <a href="#" class="nav-link menu-toggle" aria-label="Menü"><i class="icon-menu5"></i></a>
          </li>
          <li class="nav-item hidden-md-up"><a data-toggle="collapse" data-target="#navbar-mobile" class="nav-link open-navbar-container" aria-label="Araç çubuğu"><i class="icon-ellipsis pe-2x icon-icon-rotate-right-right"></i></a></li>
        </ul>
      </div>
      <div class="navbar-container content container-fluid" style="background-color: #f3f3f3;height: 100%;">
        <div id="navbar-mobile" class="collapse navbar-toggleable-sm">
          <ul class="nav navbar-nav">
            <li class="nav-item hidden-sm-down "><a class="nav-link nav-menu-main menu-toggle hidden-xs"><i class="icon-menu5"></i></a></li>

            <li class="nav-item" style="display: flex; align-items: center; gap: 10px;padding-top: 10px;">
              <?php
                $isSudo = isset($is_sudo) ? $is_sudo : false;
                $adminCustomerId = isset($admin_customer_id) ? $admin_customer_id : null;
                // Her zaman login olmuş kullanıcının customer_id'sini kullan
                $currentCustomerId = $adminCustomerId;

              ?>

              <?php if($currentCustomerId): ?>
                <form id="website_form" method="POST" action="<?php echo e(route('change-website')); ?>" style="display: inline;">
                  <?php echo csrf_field(); ?>
                  <select
                  class="form-control "
                  name="website_id" id="website_id" style="padding: 0px; min-width: 200px;" onchange="this.form.submit();" <?php echo e(!$isSudo ? 'required' : ''); ?>>
                    <?php if($isSudo): ?>
                      <option value=""><?php echo e(__('content.all_websites')); ?></option>
                    <?php endif; ?>
                    <?php $__currentLoopData = $krp_websites; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $website): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <option value="<?php echo e($website->id); ?>" <?php echo e((isset($selected_website_id) && $selected_website_id == $website->id) ? 'selected' : ''); ?>><?php echo e($website->domain); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  </select>
                </form>
              <?php else: ?>
                <select
                class="form-control mt-1"
                name="website_id" id="website_id" style="padding: 5px; min-width: 200px;" disabled>
                  <option value=""><?php echo e(__('content.all_websites')); ?></option>
                </select>
              <?php endif; ?>
            </li>
          </ul>
          <ul class="nav navbar-nav float-xs-right">
            <li class="nav-item" style="display: flex; align-items: center; margin-right: 15px;">
              <div class="dropdown" style="display: inline-block;">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle mt-1" type="button" id="language-dropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="min-width: 120px;">
                  <span id="selected-flag">
                    <?php if(Session::get('admin_locale', 'tr') == 'tr'): ?>
                      <span class="flag-icon flag-icon-tr" style="margin-right: 5px;"></span> Türkçe
                    <?php else: ?>
                      <span class="flag-icon flag-icon-gb" style="margin-right: 5px;"></span> English
                    <?php endif; ?>
                  </span>
                </button>
                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="language-dropdown">
                  <a class="dropdown-item language-option <?php echo e(Session::get('admin_locale', 'tr') == 'tr' ? 'active' : ''); ?>" href="#" data-locale="tr">
                    <span class="flag-icon flag-icon-tr" style="margin-right: 8px;"></span> Türkçe
                  </a>
                  <a class="dropdown-item language-option <?php echo e(Session::get('admin_locale', 'tr') == 'en' ? 'active' : ''); ?>" href="#" data-locale="en">
                    <span class="flag-icon flag-icon-gb" style="margin-right: 8px;"></span> English
                  </a>
                </div>
              </div>
            </li>
            <li class="dropdown dropdown-notification nav-item" style="height: auto !important; overflow: visible !important;">
              <a href="#" data-toggle="dropdown" class="nav-link nav-link-label">
                <i class="ficon icon-bell4"></i>
                <?php
                  $pendingCount = isset($pending_comments_count) ? (int) $pending_comments_count : 0;
                  $contactCount = isset($unread_contact_count) ? (int) $unread_contact_count : 0;
                  $inboxCount = isset($unread_message_count) ? (int) $unread_message_count : 0;
                  $pendingProductsCount = isset($pending_products_count) ? (int) $pending_products_count : 0;
                  $pendingKeywordsCount = isset($pending_keywords_count) ? (int) $pending_keywords_count : 0;
                  $incompleteTodosCount = isset($incomplete_todos_count) ? (int) $incomplete_todos_count : 0;
                  $notificationCount = $pendingCount + $contactCount + $inboxCount + $pendingProductsCount + $pendingKeywordsCount + $incompleteTodosCount;
                ?>
                <?php if($notificationCount > 0): ?>
                  <span class="tag tag-pill tag-default tag-danger tag-default tag-up"><?php echo e($notificationCount > 99 ? '99+' : $notificationCount); ?></span>
                <?php endif; ?>
              </a>
              <ul class="dropdown-menu dropdown-menu-media dropdown-menu-right" style="max-height: none !important; overflow: visible !important;">
                <li class="dropdown-menu-header">
                  <h6 class="dropdown-header m-0">
                    <span class="grey darken-2"><?php echo e(__('menu.notifications')); ?></span>
                    <?php if($notificationCount > 0): ?>
                      <span class="notification-tag tag tag-default tag-danger float-xs-right m-0"><?php echo e($notificationCount > 99 ? '99+' : $notificationCount); ?></span>
                    <?php endif; ?>
                  </h6>
                </li>
                <li class="list-group scrollable-container">
                  <div id="push-notify-container"></div>
                  <?php if($incompleteTodosCount > 0): ?>
                    <a href="<?php echo e(route('todo.index', ['status' => 'pending', 'user_id' => Auth::guard('admin')->user()->id, 'date_before' => now()->format('Y-m-d')])); ?>" class="list-group-item">
                      <div class="media">
                        <div class="media-left valign-middle"><i class="icon-clipboard2 icon-bg-circle bg-orange"></i></div>
                        <div class="media-body">
                          <h6 class="media-heading"><?php echo e(__('menu.incomplete_tasks_label')); ?></h6>
                          <span class="tag tag-pill tag-danger float-xs-right"><?php echo e($incompleteTodosCount > 99 ? '99+' : $incompleteTodosCount); ?></span>
                        </div>
                      </div>
                    </a>
                  <?php endif; ?>
                  <?php if($pendingCount > 0): ?>
                    <a href="<?php echo e(route('comments.index')); ?>" class="list-group-item">
                      <div class="media">
                        <div class="media-left valign-middle"><i class="icon-bubble icon-bg-circle bg-red bg-darken-1"></i></div>
                        <div class="media-body">
                          <h6 class="media-heading red darken-1"><?php echo e(__('menu.pending_comments_label')); ?></h6>
                          <span class="tag tag-pill tag-danger float-xs-right"><?php echo e($pendingCount > 99 ? '99+' : $pendingCount); ?></span>
                        </div>
                      </div>
                    </a>
                  <?php endif; ?>
                  <?php if($contactCount > 0): ?>
                    <a href="<?php echo e(route('admin-messages')); ?>" class="list-group-item">
                      <div class="media">
                        <div class="media-left valign-middle"><i class="icon-envelop icon-bg-circle bg-teal"></i></div>
                        <div class="media-body">
                          <h6 class="media-heading"><?php echo e(__('menu.unread_contact_messages_label')); ?></h6>
                          <span class="tag tag-pill tag-danger float-xs-right"><?php echo e($contactCount > 99 ? '99+' : $contactCount); ?></span>
                        </div>
                      </div>
                    </a>
                  <?php endif; ?>
                  <?php if($inboxCount > 0): ?>
                    <a href="<?php echo e(route('inbox.index')); ?>" class="list-group-item">
                      <div class="media">
                        <div class="media-left valign-middle"><i class="icon-mail6 icon-bg-circle bg-cyan"></i></div>
                        <div class="media-body">
                          <h6 class="media-heading"><?php echo e(__('menu.unread_user_messages_label')); ?></h6>
                          <span class="tag tag-pill tag-danger float-xs-right"><?php echo e($inboxCount > 99 ? '99+' : $inboxCount); ?></span>
                        </div>
                      </div>
                    </a>
                  <?php endif; ?>
                  <?php if($pendingProductsCount > 0): ?>
                    <a href="<?php echo e(route('Products.index', ['pending' => 1])); ?>" class="list-group-item">
                      <div class="media">
                        <div class="media-left valign-middle"><i class="icon-cart3 icon-bg-circle bg-amber"></i></div>
                        <div class="media-body">
                          <h6 class="media-heading"><?php echo e(__('menu.pending_products_label')); ?></h6>
                          <span class="tag tag-pill tag-danger float-xs-right"><?php echo e($pendingProductsCount > 99 ? '99+' : $pendingProductsCount); ?></span>
                        </div>
                      </div>
                    </a>
                  <?php endif; ?>
                  <?php if($pendingKeywordsCount > 0): ?>
                    <a href="<?php echo e(route('keywords.index', ['pending' => 1])); ?>" class="list-group-item">
                      <div class="media">
                        <div class="media-left valign-middle"><i class="icon-price-tag icon-bg-circle bg-purple"></i></div>
                        <div class="media-body">
                          <h6 class="media-heading"><?php echo e(__('menu.pending_keywords_label')); ?></h6>
                          <span class="tag tag-pill tag-danger float-xs-right"><?php echo e($pendingKeywordsCount > 99 ? '99+' : $pendingKeywordsCount); ?></span>
                        </div>
                      </div>
                    </a>
                  <?php endif; ?>
                  <?php if($notificationCount === 0): ?>
                    <a href="javascript:void(0)" class="list-group-item">
                      <div class="media">
                        <div class="media-left valign-middle"><i class="icon-bell4 icon-bg-circle bg-grey"></i></div>
                        <div class="media-body">
                          <p class="notification-text font-small-3 text-muted mb-0"><?php echo e(__('menu.no_notifications')); ?></p>
                        </div>
                      </div>
                    </a>
                  <?php endif; ?>
                </li>
                <li class="dropdown-menu-footer">
                  <a href="javascript:void(0)" id="push-notify-test" class="dropdown-item text-primary text-xs-center">
                    <i class="icon-bell4"></i> Test bildirim (push-notify)
                  </a>
                </li>
              </ul>
            </li>

            <li class="nav-item" style="cursor: pointer;" onclick="window.location.href='/messages'"><a href="<?php echo e(route('admin-messages')); ?>" data-toggle="dropdown" 
              class="nav-link nav-link-label"><i class="ficon icon-mail6"></i>

              <?php if(isset($total_unread_count) && $total_unread_count > 0): ?>
              <span class="tag tag-pill tag-default tag-info tag-default tag-up"><?php echo e($total_unread_count > 99 ? '99+' 
              : $total_unread_count); ?></span>
               
            <?php endif; ?>
            </a>
              
            </li>

            <li class="dropdown dropdown-user nav-item">
              <a href="#" data-toggle="dropdown" class="dropdown-toggle nav-link dropdown-user-link">
                <span class="avatar-wrap">
                  <span class="avatar avatar-online">
                    <?php if(!empty(Auth::guard('admin')->user()->avatar)): ?>
                      <img src="<?php echo e(route('media.show', Auth::guard('admin')->user()->avatar)); ?>"
                       alt="avatar">
                    <?php else: ?>
                      <img src="<?php echo e(url('images/user-thumbnail.png')); ?>" alt="avatar">
                    <?php endif; ?>
                  
                  </span>
             
                </span>
                <span class="user-name"><?php echo e(Auth::guard('admin')->user()->name); ?></span>
              </a>
              <div class="dropdown-menu dropdown-menu-right"><a href="<?php echo e(route('profile')); ?>" class="dropdown-item">
                <i class="icon-head"></i> <?php echo e(__('menu.edit_profile')); ?></a>
                <a href="<?php echo e(route('inbox.index')); ?>" class="dropdown-item"><i class="icon-mail6"></i> <?php echo e(__('menu.my_inbox')); ?>

                <?php if(isset($unread_message_count) && $unread_message_count > 0): ?>
                  <span class="nav-inbox-count"><?php echo e($unread_message_count > 99 ? '99+' : $unread_message_count); ?></span>
                <?php endif; ?>
                </a>
                <?php if(isset($unread_contact_count) && $unread_contact_count > 0): ?>
                <a href="<?php echo e(route('admin-messages')); ?>" class="dropdown-item <?php echo e(in_array(Route::currentRouteName(), ['admin-messages', 'admin-messages-detail']) ? 'active' : ''); ?>">
                  <i class="icon-envelop"></i> <?php echo e(__('menu.user_messages')); ?>

                   
                </a>
                <?php else: ?>
                <a href="<?php echo e(route('admin-messages')); ?>" class="dropdown-item <?php echo e(in_array(Route::currentRouteName(), ['admin-messages', 'admin-messages-detail']) ? 'active' : ''); ?>"><i class="icon-envelop"></i> <?php echo e(__('menu.user_messages')); ?></a>
                <?php endif; ?>
                <?php if(isset($incomplete_todos_count) && $incomplete_todos_count > 0): ?>
                <a href="<?php echo e(route('todo.index', ['status' => 'pending', 'user_id' => Auth::guard('admin')->user()->id, 'date_before' => now()->format('Y-m-d')])); ?>" class="dropdown-item"><i class="icon-clipboard2"></i> <?php echo e(__('menu.task')); ?>

                  <span class="nav-inbox-count"><?php echo e($incomplete_todos_count > 99 ? '99+' : $incomplete_todos_count); ?></span>
                </a>
                <?php else: ?>
                <a href="<?php echo e(route('todo.index')); ?>" class="dropdown-item"><i class="icon-clipboard2"></i> <?php echo e(__('menu.task')); ?></a>
                <?php endif; ?>

                <a href="<?php echo e(route('calendar.index')); ?>" class="dropdown-item"><i class="icon-calendar5"></i> <?php echo e(__('menu.calendar')); ?></a>
                <div class="dropdown-divider"></div>
                <form class="form" id="logout-form" name="logout-form" action="<?php echo e(route('logout')); ?>"
                    method="post" enctype="multipart/form-data">
                    <input type="hidden" name="_token" id="_token" value="<?php echo e(csrf_token()); ?>">
                    <a href="#" onclick="logoutfx()" class="dropdown-item"><i class="icon-power3"></i> <?php echo e(__('menu.logout')); ?></a>
                </form>
              </div>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </nav>
  <div id="toast-notify-container" aria-live="polite"></div>
  <script>
  (function() {
    var pushNotifyUrl = <?php echo json_encode(route('push-notify'), JSON_HEX_AMP); ?>;
    var toastDuration = 4500;

    function showToast(data) {
      var container = document.getElementById('toast-notify-container');
      if (!container) return;
      var type = (data.type || 'info').toLowerCase();
      var typeClass = 'toast-notify-success';
      if (type === 'warning') typeClass = 'toast-notify-warning';
      else if (type === 'danger' || type === 'error') typeClass = 'toast-notify-danger';
      else typeClass = '';
      var el = document.createElement('div');
      el.className = 'toast-notify-item ' + typeClass;
      el.setAttribute('role', 'alert');
      el.innerHTML = '<div class="toast-notify-title">' + (data.title || 'Bildirim') + '</div>' +
        (data.message ? '<div class="toast-notify-message">' + data.message + '</div>' : '') +
        (data.created_at ? '<div class="toast-notify-time">' + data.created_at + '</div>' : '');
      container.appendChild(el);
      setTimeout(function() {
        el.classList.add('toast-notify-hide');
        setTimeout(function() {
          if (el.parentNode) el.parentNode.removeChild(el);
        }, 300);
      }, toastDuration);
    }

    function showPushNotification(data) {
      var iconClass = 'icon-bell4 icon-bg-circle bg-cyan';
      if (data.type === 'success') iconClass = 'icon-checkmark-circle icon-bg-circle bg-success';
      if (data.type === 'warning') iconClass = 'icon-warning22 icon-bg-circle bg-orange';
      if (data.type === 'danger' || data.type === 'error') iconClass = 'icon-cross2 icon-bg-circle bg-danger';
      var html = '<a href="javascript:void(0)" class="list-group-item list-group-item-push">' +
        '<div class="media"><div class="media-left valign-middle"><i class="' + iconClass + '"></i></div>' +
        '<div class="media-body"><h6 class="media-heading">' + (data.title || 'Bildirim') + '</h6>' +
        '<p class="notification-text font-small-3 text-muted mb-0">' + (data.message || '') + '</p>' +
        '<small class="text-muted">' + (data.created_at || '') + '</small></div></div></a>';
      var pushContainer = document.getElementById('push-notify-container');
      if (pushContainer) {
        pushContainer.insertAdjacentHTML('afterbegin', html);
      }
      showToast(data);
    }
    document.addEventListener('click', function(e) {
      if (e.target.id === 'push-notify-test' || e.target.closest('#push-notify-test')) {
        e.preventDefault();
        var xhr = new XMLHttpRequest();
        xhr.open('GET', pushNotifyUrl, true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.onreadystatechange = function() {
          if (xhr.readyState === 4 && xhr.status === 200) {
            try {
              var data = JSON.parse(xhr.responseText);
              showPushNotification(data);
            } catch (err) {}
          }
        };
        xhr.send();
      }
    });
    window.showToastNotify = showToast;
  })();
  </script>
  <script>
  (function() {
    function krpNavbarMobileMenuExclude() {
      if (typeof jQuery === 'undefined' || !jQuery.fn || typeof jQuery.fn.collapse === 'undefined') {
        return;
      }
      var $ = jQuery;
      function isMobileNav() {
        return window.matchMedia('(max-width: 767.98px)').matches;
      }
      function navbarCollapseOpen($el) {
        return $el.length && ($el.hasClass('in') || $el.hasClass('show'));
      }
      /* Sol menü (hamburger): mobilde üst çubuk açıksa kapat */
      $(document).on('click', '.menu-toggle', function() {
        if (!isMobileNav()) return;
        var $nm = $('#navbar-mobile');
        if (navbarCollapseOpen($nm)) {
          $nm.collapse('hide');
        }
      });
      /* Üst çubuk (ellipsis): mobilde açılırken sol menü açıksa kapat */
      $(document).on('click', '.open-navbar-container', function() {
        if (!isMobileNav()) return;
        var $nm = $('#navbar-mobile');
        if (navbarCollapseOpen($nm)) return;
        if ($('body').hasClass('vertical-overlay-menu') && $('body').hasClass('menu-open')) {
          if (typeof $.robust !== 'undefined' && $.robust.menu && typeof $.robust.menu.hide === 'function') {
            $.robust.menu.hide();
          }
        }
      });
    }
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', krpNavbarMobileMenuExclude);
    } else {
      krpNavbarMobileMenuExclude();
    }
  })();
  </script>
  <?php if(session('push_notify')): ?>
  <script>
  document.addEventListener('DOMContentLoaded', function() {
    if (window.showToastNotify) {
      showToastNotify(<?php echo json_encode(session('push_notify'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>);
    }
  });
  </script>
  <?php endif; ?>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/partials/nav.blade.php ENDPATH**/ ?>