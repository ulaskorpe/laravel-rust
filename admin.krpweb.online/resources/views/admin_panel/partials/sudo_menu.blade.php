<li style="height: 40px;">&nbsp;</li>
<li class="nav-item  @if(isset($selectedLink) && ($selectedLink =='customers' || $selectedLink =='sudo-customers')) active @endif ">
  <a href="{{route('customers.index')}}"><i class="icon-coin-dollar"></i>
  <span data-i18n="nav.changelog.main" class="menu-title">{{ __('menu.customers') }}  </span>
   </a>
</li>
      
<li class="nav-item  @if(isset($selectedLink) && $selectedLink =='users') active @endif ">
  <a href="{{route('Users.index')}}"><i class="icon-android-people"></i>
  <span data-i18n="nav.changelog.main" class="menu-title">{{ __('menu.users') }}  </span>
   </a>
</li>
<li class="nav-item  @if(isset($selectedLink) && $selectedLink =='content') active @endif ">
  <a href="{{route('content-list')}}"><i class="icon-th-list"></i>
  <span data-i18n="nav.changelog.main" class="menu-title">{{ __('menu.content') }}  </span>
   </a>
</li>

<li class="nav-item  @if(isset($selectedLink) && $selectedLink =='sudo-websites') active @endif ">
  <a href="{{route('websites.index')}}"><i class="icon-earth"></i>
  <span data-i18n="nav.changelog.main" class="menu-title">{{ __('menu.websites') }}  </span>
   </a>
</li>

<li class="nav-item  @if(isset($selectedLink) && $selectedLink =='services') active @endif ">
  <a href="{{route('services.index')}}"><i class="icon-cogs2"></i>
  <span data-i18n="nav.changelog.main" class="menu-title">{{ __('menu.services') }}  </span>
   </a>
</li>

 
<li class="nav-item  @if(isset($selectedLink) && $selectedLink =='sudo-types') active @endif ">
  <a href="{{route('sudo.types.index')}}"><i class="icon-list"></i>
  <span data-i18n="nav.changelog.main" class="menu-title">{{ __('menu.content_types') }}  </span>
   </a>
</li>
<li class="nav-item  @if(isset($selectedLink) && $selectedLink =='admin-list') active @endif ">
  <a href="{{ route('sudo.admin-list') }}"><i class="icon-users"></i>
  <span data-i18n="nav.changelog.main" class="menu-title">{{ __('menu.admins') }}  </span>
   </a>
</li>
<li class="nav-item  @if(isset($selectedLink) && $selectedLink =='customer-menus') active @endif ">
  <a href="{{ route('customer-menus.index') }}"><i class="icon-menu"></i>
  <span data-i18n="nav.changelog.main" class="menu-title">{{ __('menu.customer_menus') }}</span>
   </a>
</li>
<li class="nav-item  @if(isset($selectedLink) && $selectedLink =='keywords') active @endif ">
  <a href="{{ route('keywords.index') }}"><i class="icon-tag"></i>
  <span data-i18n="nav.changelog.main" class="menu-title">{{ __('menu.keywords') }}</span>
   </a>
</li>
<li class="nav-item  @if(isset($selectedLink) && $selectedLink =='comments') active @endif ">
  <a href="{{ route('comments.index') }}"><i class="icon-bubble"></i>
  <span data-i18n="nav.changelog.main" class="menu-title">{{ __('menu.comments') }}</span>
   </a>
</li>
<li class="nav-item  @if(isset($selectedLink) && $selectedLink =='messages') active @endif ">
  <a href="{{ route('admin-messages') }}"><i class="icon-envelop"></i>
  <span data-i18n="nav.changelog.main" class="menu-title">{{ __('menu.messages') }}</span>
   </a>
</li>
<li class="nav-item">
  <a href="#"><i class="icon-key"></i>
  <span data-i18n="nav.changelog.main" class="menu-title">{{ __('menu.roles') }}  </span>
   </a>
</li>