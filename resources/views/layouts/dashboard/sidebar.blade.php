 <aside id="logo-sidebar"
    class="fixed top-0 left-0 z-40 w-56 h-screen pt-20 transition-transform -translate-x-full {{ request()->routeIs('dashboard') ? '' : 'xl:translate-x-0' }} bg-white border-r border-gray-200 dark:bg-gray-800 dark:border-gray-700"
     :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
     aria-label="Sidebar">
     <div class="h-full px-2 pb-3 overflow-y-auto bg-white dark:bg-gray-800">
         <ul class="space-y-1 font-medium text-sm">
             <div class="flex items-center my-2.5">
                 <div class="flex-grow border-t border-gray-300 dark:border-gray-700"></div>
                 <span class="mx-2 text-[10px] text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                     Analitik
                 </span>
                 <div class="flex-grow border-t border-gray-300 dark:border-gray-700"></div>
             </div>
             <li>
                 <a wire:navigate href="{{ route('dashboard') }}"
                     class="flex items-center px-2 py-1.5 text-gray-900 rounded-lg dark:text-white hover:bg-gray-100 dark:hover:bg-gray-700 group
                     {{ request()->routeIs('dashboard') ? 'bg-gray-200 dark:bg-gray-600' : '' }}">
                     <i class="fa-solid fa-chart-line w-4 text-center text-xs"></i>
                     <span class="ms-2.5">Dashboard</span>
                 </a>
             </li>
             <div class="flex items-center my-2.5">
                 <div class="flex-grow border-t border-gray-300 dark:border-gray-700"></div>
                 <span class="mx-2 text-[10px] text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                     Pasar
                 </span>
                 <div class="flex-grow border-t border-gray-300 dark:border-gray-700"></div>
             </div>

             <li>
                 <button type="button"
                     class="flex items-center w-full px-2 py-1.5 text-sm text-gray-900 transition duration-75 rounded-lg group hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700"
                     aria-controls="dropdown-pasar" data-collapse-toggle="dropdown-pasar">

                     <i class="fa-solid fa-cart-shopping w-4 text-center text-xs"></i>

                     <span class="flex-1 ms-2.5 text-left rtl:text-right whitespace-nowrap">
                        Pasar
                     </span>

                     <i class="fa-solid fa-sort-down text-xs"></i>
                  </button>

                 <ul id="dropdown-pasar"
                     class="text-[13px] py-1 space-y-1">
                     <li>
                         <a wire:navigate href="{{ route('dashboard.sarana-prasarana') }}"
                             class="flex items-center w-full px-2 py-1.5 rounded-lg pl-7 transition duration-75 group
                            text-gray-900 dark:text-white
                            hover:bg-gray-100 dark:hover:bg-gray-700
                            {{ request()->routeIs('dashboard.sarana-prasarana') ? 'bg-gray-200 dark:bg-gray-600' : '' }}">
                             <i class="fa-solid fa-arrow-right text-[10px]"></i>
                             <span class="ml-2">Sarana Prasarana</span>
                         </a>
                     </li>
                     <li>
                         <a wire:navigate href="{{ route('dashboard.pendapatan-pasar') }}"
                             class="flex items-center w-full px-2 py-1.5 rounded-lg pl-7 transition duration-75 group
                            text-gray-900 dark:text-white
                            hover:bg-gray-100 dark:hover:bg-gray-700
                            {{ request()->routeIs('dashboard.pendapatan-pasar') ? 'bg-gray-200 dark:bg-gray-600' : '' }}">
                             <i class="fa-solid fa-arrow-right text-[10px]"></i>
                             <span class="ml-2">Pendapatan Pasar</span>
                         </a>
                     </li>
                     <li>
                         <a wire:navigate href="{{ route('dashboard.data-pedagang') }}"
                             class="flex items-center w-full px-2 py-1.5 rounded-lg pl-7 transition duration-75 group
                            text-gray-900 dark:text-white
                            hover:bg-gray-100 dark:hover:bg-gray-700
                            {{ request()->routeIs('dashboard.data-pedagang') ? 'bg-gray-200 dark:bg-gray-600' : '' }}">
                             <i class="fa-solid fa-arrow-right text-[10px]"></i>
                             <span class="ml-2">Data Pedagang</span>
                         </a>
                     </li>

                 </ul>
             </li>

             {{-- <div class="flex items-center my-4">
                 <div class="flex-grow border-t border-gray-300 dark:border-gray-700"></div>
                 <span class="mx-3 text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                     Konten
                 </span>
                 <div class="flex-grow border-t border-gray-300 dark:border-gray-700"></div>
             </div>

             <li>
                 <button type="button"
                     class="flex items-center w-full p-2 text-base text-gray-900 transition duration-75 rounded-lg group hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700"
                     aria-controls="dropdown-posts" data-collapse-toggle="dropdown-posts">
                     <i class="fa-regular fa-pen-to-square"></i>
                     <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">Berita</span>
                     <i class="fa-solid fa-sort-down"></i>
                 </button>
                 <ul id="dropdown-posts"
                     class="text-sm {{ request()->routeIs(['dashboard.posts.index','dashboard.posts.create','dashboard.posts.edit','dashboard.categories','dashboard.tags']) ? '' : 'hidden' }} py-2 space-y-2">
                     <li>
                         <a wire:navigate href="{{ route('dashboard.posts.index') }}"
                             class="flex items-center w-full p-2 rounded-lg pl-11 transition duration-75 group
                            text-gray-900 dark:text-white
                            hover:bg-gray-100 dark:hover:bg-gray-700
                            {{ request()->routeIs(['dashboard.posts.index','dashboard.posts.create','dashboard.posts.edit']) ? 'bg-gray-200 dark:bg-gray-600' : '' }}">
                             <i class="fa-solid fa-arrow-right"></i>
                             <span class="ml-2">Manajemen Berita</span>
                         </a>
                     </li>
                     <li>
                         <a wire:navigate href="{{ route('dashboard.categories') }}" class="flex items-center w-full p-2 rounded-lg pl-11 transition duration-75 group
                               text-gray-900 dark:text-white
                               hover:bg-gray-100 dark:hover:bg-gray-700
                               {{ request()->routeIs('dashboard.categories') ? 'bg-gray-200 dark:bg-gray-600' : '' }}">
                             <i class="fa-solid fa-arrow-right"></i>
                             <span class="ml-2">Manajemen Kategori</span>
                         </a>
                     </li>

                     <li>
                         <a wire:navigate href="{{ route('dashboard.tags') }}" class="flex items-center w-full p-2 rounded-lg pl-11 transition duration-75 group
                               text-gray-900 dark:text-white
                               hover:bg-gray-100 dark:hover:bg-gray-700
                               {{ request()->routeIs('dashboard.tags') ? 'bg-gray-200 dark:bg-gray-600' : '' }}">
                             <i class="fa-solid fa-arrow-right"></i>
                             <span class="ml-2">Manajemen Tag</span>
                         </a>
                     </li>


                 </ul>
             </li> --}}
         </ul>

         @hasanyrole('admin|opd')
         <ul class="space-y-1 font-medium text-sm">
             <div class="flex items-center my-2.5">
                 <div class="flex-grow border-t border-gray-300 dark:border-gray-700"></div>
                 <span class="mx-2 text-[10px] text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                     Informasi
                 </span>
                 <div class="flex-grow border-t border-gray-300 dark:border-gray-700"></div>
             </div>
             <li>
                 <a wire:navigate href="{{ route('dashboard.announcements.index') }}"
                     class="flex items-center px-2 py-1.5 text-gray-900 rounded-lg dark:text-white hover:bg-gray-100 dark:hover:bg-gray-700 group
                     {{ request()->routeIs('dashboard.announcements.index') ? 'bg-gray-200 dark:bg-gray-600' : '' }}">
                     <i class="fa-solid fa-bullhorn w-4 text-center text-xs"></i>
                     <span class="ms-2.5">Pengumuman</span>
                 </a>
             </li>
         </ul>
         @endhasanyrole

         <ul class="space-y-1 font-medium text-sm">
             <div class="flex items-center my-2.5">
                 <div class="flex-grow border-t border-gray-300 dark:border-gray-700"></div>
                 <span class="mx-2 text-[10px] text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                     Pengaturan
                 </span>
                 <div class="flex-grow border-t border-gray-300 dark:border-gray-700"></div>
             </div>

             <li>
                 <a wire:navigate href="{{ route('dashboard.profile') }}"
                     class="flex items-center px-2 py-1.5 text-gray-900 rounded-lg transition hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700
                     {{ request()->routeIs('dashboard.profile') ? 'bg-gray-200 dark:bg-gray-600' : '' }}">
                     <svg class="h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                         fill="currentColor" aria-hidden="true">
                         <path
                             d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-4.42 0-8 2.24-8 5v3h16v-3c0-2.76-3.58-5-8-5Z" />
                     </svg>
                     <span class="ms-2.5">Profil Akun</span>
                 </a>
             </li>
         </ul>

         @role('admin')
         <ul class="space-y-1 font-medium text-sm">
             {{-- SETTINGS --}}
             <li>
                 <button type="button" class="flex items-center w-full px-2 py-1.5 text-sm text-gray-900 transition duration-75 rounded-lg
                        hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700" aria-controls="dropdown-settings"
                     data-collapse-toggle="dropdown-settings">
                     <i class="fa-solid fa-gear w-4 text-center text-xs"></i>
                     <span class="flex-1 ms-2.5 text-left whitespace-nowrap">App</span>
                     <i class="fa-solid fa-sort-down text-xs"></i>
                 </button>

                 <ul id="dropdown-settings" class="{{ request()->routeIs(
                     'dashboard.roles.*',
                     'dashboard.users.index'
                  ) ? '' : 'hidden' }} py-1 space-y-1">

                     {{-- ROLE & PERMISSIONS --}}
                     <li class="text-[13px]">
                         <button type="button" class="flex items-center w-full px-2 py-1.5 pl-7 text-gray-900 transition duration-75 rounded-lg
                                 hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700"
                             aria-controls="dropdown-role-permission" data-collapse-toggle="dropdown-role-permission">
                             <i class="fas fa-users-cog text-xs"></i>
                             <span class="flex-1 ms-2 text-left whitespace-nowrap">
                                Pengaturan Akun
                             </span>
                             <i class="fa-solid fa-sort-down text-xs"></i>
                         </button>

                         <ul id="dropdown-role-permission" class="{{ request()->routeIs(
                              'dashboard.roles.*',
                              'dashboard.users.index'
                        ) ? '' : 'hidden' }} py-1 space-y-1">
                             {{-- Roles --}}
                             <li>
                                 <a wire:navigate href="{{ route('dashboard.roles.index') }}"
                                     class="flex items-center w-full px-2 py-1.5 pl-10 rounded-lg transition
                                       text-gray-900 dark:text-white
                                       hover:bg-gray-100 dark:hover:bg-gray-700
                                       {{ request()->routeIs('dashboard.roles.*') ? 'bg-gray-200 dark:bg-gray-600' : '' }}">
                                     <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                     <span class="ml-2">Peran</span>
                                 </a>
                             </li>
                             {{-- Users Management --}}
                             <li>
                                 <a wire:navigate href="{{ route('dashboard.users.index') }}"
                                     class="flex items-center w-full px-2 py-1.5 pl-10 rounded-lg transition
                                       text-gray-900 dark:text-white
                                       hover:bg-gray-100 dark:hover:bg-gray-700
                                       {{ request()->routeIs('dashboard.users.index') ? 'bg-gray-200 dark:bg-gray-600' : '' }}">
                                     <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                     <span class="ml-2">Akun Login</span>
                                 </a>
                             </li>
                         </ul>
                     </li>

                 </ul>
             </li>
         </ul>
         @endrole

     </div>
 </aside>
