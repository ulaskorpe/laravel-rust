<?php

namespace App\Enums;

enum Permission: string
{
    case CustomersView = 'customers.view';
    case CustomersManage = 'customers.manage';
    case CustomersSuspend = 'customers.suspend';

    case CompaniesView = 'companies.view';
    case CompaniesManage = 'companies.manage';
    case CompaniesSuspend = 'companies.suspend';

    case UsersView = 'users.view';
    case UsersManage = 'users.manage';
    case UsersSuspend = 'users.suspend';

    case WebsitesView = 'websites.view';
    case WebsitesManage = 'websites.manage';
    case WebsitesUpdate = 'websites.update';

    case ContentTypesView = 'content-types.view';
    case ContentTypesManage = 'content-types.manage';

    case CategoryTypesView = 'category-types.view';
    case CategoryTypesManage = 'category-types.manage';

    case CategoriesView = 'categories.view';
    case CategoriesManage = 'categories.manage';

    case ConversationsView = 'conversations.view';

    /**
     * Permissions that only read data inside the actor's tenant.
     *
     * @return array<int, self>
     */
    public static function viewOnly(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $permission): bool => str_ends_with($permission->value, '.view'),
        ));
    }
}
