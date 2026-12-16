<div id="main-menu" data-scroll-to-active="true" class="main-menu menu-dark menu-fixed menu-shadow menu-accordion">

    <!-- main menu content-->
    <div class="main-menu-content">
      <ul id="main-menu-navigation" data-menu="menu-navigation" class="navigation navigation-main">

        <?php
            $isSudo = false;
        ?>
      
 
        
      <?php
      $adminCustomer = $admin_customer ?? null;
      $adminWebsites = $krp_websites ?? collect([]);
      $menuTypes = $menu_types ?? collect([]);
      $customerMenus = $customer_menus ?? collect([]);
      $selectedLang = strtolower(Session::get('admin_locale', 'tr')); // tr veya en
  ?>
  
  <li style="height: 40px;">&nbsp;</li>
  
  <?php if($adminCustomer): ?>
  <li class="nav-item <?php if(Route::currentRouteName() === 'customer-settings'): ?> active <?php endif; ?>">
      <a href="<?php echo e(route('customer-settings')); ?>"><i class="icon-user"></i>
          <span class="menu-title"><?php echo e(__('menu.my_customer_info')); ?></span>
      </a>
  </li>
  <?php endif; ?>
  
  <?php if($adminWebsites->count() > 0): ?>
  <li class="nav-item has-sub">
      <a href="#"><i class="icon-earth"></i>
          <span class="menu-title"><?php echo e(__('menu.my_websites')); ?></span>
      </a>
      <ul class="menu-content">
          <?php $__currentLoopData = $adminWebsites; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $website): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <?php
              $currentRoute = Route::currentRouteName();
              $isWebsiteActive = ($currentRoute === 'websites.edit' && (int) request()->route('id') === (int) $website->id);
          ?>
          <li class="<?php if($isWebsiteActive): ?> active <?php endif; ?>">
              <a href="<?php echo e(route('websites.edit', $website->id)); ?>" class="menu-item">
                  <i class="icon-globe"></i>
                  <span><?php echo e($website->domain); ?></span>
              </a>
          </li>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  
      </ul>
  </li>
  <li class="nav-item <?php if(isset($selectedLink) && $selectedLink == 'media_library'): ?> active <?php endif; ?>">
      <a href="<?php echo e(route('media-library')); ?>">
          <i class="icon-image4"></i>
          <span class="menu-title"><?php echo e(__('menu.media_library')); ?></span>
      </a>
  </li>
  
  <?php if($menuTypes->count() > 0): ?>
      <?php $__currentLoopData = $menuTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <?php
              // Aktif link kontrolü: content-update veya content-list route'unda bu type seçili mi?
              $isActive = false;
              $currentRoute = Route::currentRouteName();
              $currentTypeSlug = $currentTypeSlug ?? null;
              $currentTypeId = $currentTypeId ?? null;
  
              if ($currentRoute == 'content-update' && isset($currentTypeId) && $currentTypeId == $type->id) {
                  $isActive = true;
              } elseif ($currentRoute == 'content-list' && isset($currentTypeSlug) && $currentTypeSlug == $type->slug) {
                  $isActive = true;
              } elseif ($currentRoute == 'content-create' && isset($currentTypeId) && $currentTypeId == $type->id) {
                  $isActive = true;
              }
          ?>
          <li class="nav-item <?php if($isActive): ?> active <?php endif; ?>">
              <a href="<?php echo e(route('content-list', $type->slug)); ?>">
                  <?php if($type->icon): ?>
                      <i class="<?php echo e($type->icon); ?>"></i>
                  <?php endif; ?>
                  <span class="menu-title"><?php echo e($type->title[Session::get('admin_locale', 'tr')] ?? ''); ?></span>
              </a>
          </li>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  <?php endif; ?>
  
  <?php if($customerMenus->count() > 0): ?>
      <?php $__currentLoopData = $customerMenus; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $menu): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <?php
              $currentRoute = Route::currentRouteName();
              $menuPath = rtrim(parse_url($menu->url ?? '', PHP_URL_PATH) ?? '', '/');
              $usersIndexPath = rtrim(parse_url(route('Users.index'), PHP_URL_PATH), '/');
              $isUsersIndexLink = ($menuPath !== '' && $menuPath === $usersIndexPath);
              $isUsersRoute = $currentRoute === 'Users.index' || $currentRoute === 'Users.create' || $currentRoute === 'Users.edit' || str_starts_with((string) $currentRoute, 'Users.');
              // Admins (yöneticiler) linki için aktiflik kontrolü
              $adminsIndexPath = rtrim(parse_url(route('sudo.admin-list'), PHP_URL_PATH), '/');
              $isAdminsIndexLink = ($menuPath !== '' && $menuPath === $adminsIndexPath);
              $isAdminsRoute = $currentRoute === 'sudo.admin-list' || $currentRoute === 'sudo.admin-create' || $currentRoute === 'sudo.admin-edit' || str_starts_with((string) $currentRoute, 'sudo.admin-');

              // Comments (yorumlar) linki için aktiflik kontrolü
              $commentsIndexPath = rtrim(parse_url(route('comments.index'), PHP_URL_PATH), '/');
              $isCommentsIndexLink = ($menuPath !== '' && $menuPath === $commentsIndexPath);
              $isCommentsRoute = $currentRoute === 'comments.index'
                  || $currentRoute === 'comments.show'
                  || $currentRoute === 'comments.update'
                  || $currentRoute === 'comments.toggle-approved'
                  || $currentRoute === 'comments.destroy'
                  || str_starts_with((string) $currentRoute, 'comments.');

              // Categories (kategoriler) linki için aktiflik kontrolü
              $categoriesIndexPath = rtrim(parse_url(route('categories.index'), PHP_URL_PATH), '/');
              $isCategoriesIndexLink = ($menuPath !== '' && $menuPath === $categoriesIndexPath);
              $isCategoriesRoute = $currentRoute === 'categories.index'
                  || $currentRoute === 'categories.create'
                  || $currentRoute === 'categories.edit'
                  || $currentRoute === 'categories.update'
                  || $currentRoute === 'categories.store'
                  || str_starts_with((string) $currentRoute, 'categories.');

              // Products (urunler) linki icin aktiflik kontrolu
              $productsIndexPath = rtrim(parse_url(route('Products.index'), PHP_URL_PATH), '/');
              $isProductsIndexLink = ($menuPath !== '' && $menuPath === $productsIndexPath);
              $isProductsRoute = $currentRoute === 'Products.index'
                  || $currentRoute === 'Products.create'
                  || $currentRoute === 'Products.edit'
                  || str_starts_with((string) $currentRoute, 'Products.');

              // Keywords (etiketler) linki icin aktiflik kontrolu
              $keywordsIndexPath = rtrim(parse_url(route('keywords.index'), PHP_URL_PATH), '/');
              $isKeywordsIndexLink = ($menuPath !== '' && $menuPath === $keywordsIndexPath);
              $isKeywordsRoute = $currentRoute === 'keywords.index'
                  || $currentRoute === 'keywords.store'
                  || $currentRoute === 'keywords.destroy'
                  || $currentRoute === 'keywords.toggle-approved'
                  || $currentRoute === 'keywords.autocomplete'
                  || str_starts_with((string) $currentRoute, 'keywords.');

              // Messages (kullanıcı mesajları / contact) linki için aktiflik kontrolü
              $messagesPath = rtrim(parse_url(route('admin-messages'), PHP_URL_PATH), '/');
              $isMessagesIndexLink = ($menuPath !== '' && $menuPath === $messagesPath);
              $isMessagesRoute = $currentRoute === 'admin-messages' || $currentRoute === 'admin-messages-detail';

              // Newsletter linki için aktiflik kontrolü
              $newsletterIndexPath = rtrim(parse_url(route('newsletter.index'), PHP_URL_PATH), '/');
              $isNewsletterIndexLink = ($menuPath !== '' && $menuPath === $newsletterIndexPath);
              $isNewsletterRoute = str_starts_with((string) $currentRoute, 'newsletter.');

              $isActive = ($isUsersIndexLink && $isUsersRoute)
                  || ($isAdminsIndexLink && $isAdminsRoute)
                  || ($isCommentsIndexLink && $isCommentsRoute)
                  || ($isCategoriesIndexLink && $isCategoriesRoute)
                  || ($isProductsIndexLink && $isProductsRoute)
                  || ($isKeywordsIndexLink && $isKeywordsRoute)
                  || ($isMessagesIndexLink && $isMessagesRoute)
                  || ($isNewsletterIndexLink && $isNewsletterRoute);
          ?>
          <li class="nav-item <?php if($isActive): ?> active <?php endif; ?>">
              <a href="<?php echo e($menu->url ?? '#'); ?>">
                  <?php if($menu->icon): ?>
                      <i class="<?php echo e($menu->icon); ?>"></i>
                  <?php endif; ?>
                  <span class="menu-title"><?php echo e($menu->title[Session::get('admin_locale', 'tr')] ?? ''); ?></span>
              </a>
          </li>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  <?php endif; ?>
  <?php endif; ?>
  
  
  
  
        
           
        
      </ul>
    </div>
    <!-- /main menu content-->
    <!-- main menu footer-->

    <!-- main menu footer-->
  </div>
<?php /**PATH /home/vagrant/code/krpweb-admin/resources/views/admin_panel/partials/menu.blade.php ENDPATH**/ ?>