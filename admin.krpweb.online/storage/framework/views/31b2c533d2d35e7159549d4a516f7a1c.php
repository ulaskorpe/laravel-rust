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
</style>
<nav class="header-navbar navbar navbar-with-menu navbar-fixed-top navbar-semi-dark navbar-shadow" style="background-color: #1D2B36;" >
    <div class="navbar-wrapper" >
      <div class="navbar-header navbar-semi-dark">
        <ul class="nav navbar-nav"  >
     <li class="nav-item" ><a href="<?php echo e(route('dashboard')); ?>" class="navbar-brand nav-link">

            <img alt="branding logo" src="<?php echo e(url('/images/krp-transparent-removebg-preview.png')); ?>"
             data-expand="<?php echo e(url('/images/krp-transparent-removebg-preview.png')); ?>" style="max-width: 150px"
             data-collapse="<?php echo e(url('/images/krp-transparent-removebg-preview.png')); ?>"  class="brand-logo">

            </li>
          <li class="nav-item hidden-md-up float-xs-right"><a data-toggle="collapse" data-target="#navbar-mobile" class="nav-link open-navbar-container"><i class="icon-ellipsis pe-2x icon-icon-rotate-right-right"></i></a></li>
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
                  class="form-control mt-1"
                  name="website_id" id="website_id" style="padding: 5px; min-width: 200px;" onchange="this.form.submit();" <?php echo e(!$isSudo ? 'required' : ''); ?>>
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
                
              </ul>
            </li>

            <li class="nav-item" style="cursor: pointer;" onclick="window.location.href='<?php echo e(route('admin-messages')); ?>'"><a href="<?php echo e(route('admin-messages')); ?>" data-toggle="dropdown" 
              class="nav-link nav-link-label"><i class="ficon icon-mail6"></i>

              <?php if(isset($total_unread_count) && $total_unread_count > 0): ?>
              <span class="tag tag-pill tag-default tag-info tag-default tag-up"><?php echo e($total_unread_count > 99 ? '99+' : $total_unread_count); ?></span>
               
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
<?php /**PATH /home/vagrant/code/krpweb-admin/resources/views/admin_panel/partials/nav.blade.php ENDPATH**/ ?>