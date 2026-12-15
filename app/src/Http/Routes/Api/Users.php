<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Chevereto\Http\Routes\Api;

use Chevere\Router\Interfaces\RoutesInterface;
use Chevereto\Authorization\RoleName;
use Chevereto\Http\Controllers\Api\Account\AccountGet;
use Chevereto\Http\Controllers\Api\User\UserAlbumsGet;
use Chevereto\Http\Controllers\Api\User\UserApiKeyDelete;
use Chevereto\Http\Controllers\Api\User\UserApiKeyPost;
use Chevereto\Http\Controllers\Api\User\UserAuthenticatorAppDelete;
use Chevereto\Http\Controllers\Api\User\UserAuthenticatorAppPost;
use Chevereto\Http\Controllers\Api\User\UserAvatarDelete;
use Chevereto\Http\Controllers\Api\User\UserAvatarPost;
use Chevereto\Http\Controllers\Api\User\UserBackgroundDelete;
use Chevereto\Http\Controllers\Api\User\UserBackgroundPost;
use Chevereto\Http\Controllers\Api\User\UserFilesGet;
use Chevereto\Http\Controllers\Api\User\UserFollowDelete;
use Chevereto\Http\Controllers\Api\User\UserFollowersGet;
use Chevereto\Http\Controllers\Api\User\UserFollowPut;
use Chevereto\Http\Controllers\Api\User\UserFollowingGet;
use Chevereto\Http\Controllers\Api\User\UserGet;
use Chevereto\Http\Controllers\Api\User\UserLikedAlbumsGet;
use Chevereto\Http\Controllers\Api\User\UserLikedFilesGet;
use Chevereto\Http\Controllers\Api\User\UserPasswordPut;
use Chevereto\Http\Controllers\Api\User\UserSearchAlbumsGet;
use Chevereto\Http\Controllers\Api\User\UserSearchFilesGet;
use Chevereto\Http\Controllers\Api\User\UserSettingsGet;
use Chevereto\Http\Controllers\Api\User\UserSettingsPatch;
use Chevereto\Http\Middlewares\RequireAnyRole;
use Chevereto\Http\Middlewares\RequireAuthenticated;
use Chevereto\Http\Middlewares\RequireCondition;
use Chevereto\Http\Middlewares\RequireNotSelf;
use Chevereto\Http\Middlewares\RequirePermission;
use Chevereto\Http\Middlewares\RequireSetting;
use Chevereto\Http\Middlewares\RequireUserAttribute;
use Chevereto\Permissions\UserPermission;
use function Chevere\Http\middlewares;
use function Chevere\Router\route;
use function Chevere\Router\routes;

final class Users
{
    public static function routes(): RoutesInterface
    {
        $requireNotSelf = RequireNotSelf::with('id');
        $requirePermissionUserUploadAsset = RequirePermission::with(
            UserPermission::UploadAsset
        );
        $requirePermissionUserEdit = RequirePermission::with(
            UserPermission::Edit
        );
        $requireRoleAdminOrManager = RequireAnyRole::with(
            RoleName::Admin,
            RoleName::Manager
        );
        $requireConditionSearchEnabled = RequireCondition::with(
            403,
            'Search is disabled',
            search_enabled: true,
        );
        $requireSettingEnableApiUser = RequireSetting::with(
            403,
            'API key usage is currently disabled',
            enable_api_user: true
        );
        $requireSettingEnableLikes = RequireSetting::with(
            403,
            'Likes are currently disabled',
            enable_likes: true
        );
        $requireSettingEnableFollowers = RequireSetting::with(
            403,
            'Followers are currently disabled',
            enable_followers: true
        );
        $requireUserAttributeIsNotPrivate = RequireUserAttribute::with(
            403,
            "Private users can't follow other users",
            is_private: false,
        );

        return routes(
            // route(
            //     '/api/random',
            //     GET: RandomGet::class,
            // ),
            // route(
            //     '/api/explore/recent',
            //     GET: ,
            // ),
            // route(
            //     '/api/explore/trending',
            //     GET: ,
            // ),
            // route(
            //     '/api/explore/popular',
            //     GET: ,
            // ),
            // route(
            //     '/api/explore/following',
            //     GET: ,
            // ),
            // route(
            //     '/api/explore/images',
            //     GET: ,
            // ),
            // route(
            //     '/api/explore/videos',
            //     GET: ,
            // ),
            // route(
            //     '/api/explore/animated',
            //     GET: ,
            // ),
            // route(
            //     '/api/explore/tags',
            //     GET: ,
            // ),
            // route(
            //     '/api/explore/albums',
            //     GET: ,
            // ),
            // route(
            //     '/api/explore/users',
            //     GET: ,
            // ),
            // route(
            //     '/api/tags-top',
            //     // GET: ,
            // ),
            // route(
            //     '/api/search/files',
            //     // GET: ,
            // ),
            // route(
            //     '/api/search/albums',
            //     // GET: ,
            // ),
            // route(
            //     '/api/search/users',
            //     // GET: ,
            // ),
            // route(
            //     '/api/albums',
            //     // POST: ,
            //     // GET: ,
            // ),
            // route(
            //     '/api/albums/{id}',
            //     // GET: ,
            //     // PATCH: ,
            //     // DELETE: ,
            // ),
            // route(
            //     '/api/albums/{id}/cover',
            //     // POST: ,
            //     // DELETE: ,
            // ),
            // route(
            //     '/api/files',
            //     // POST: ,
            //     // GET: ,
            // ),
            // route(
            //     '/api/files/{id}',
            //     // GET: ,
            //     // PATCH: ,
            //     // DELETE: ,
            // ),
            // route(
            //     '/api/files-flags',
            //     // POST: ,
            // ),
            // route(
            //     '/api/users',
            //     // GET: ,
            //     // POST: ,
            // ),
            // route(
            //     '/api/tags',
            //     // POST: ,
            //     // GET: ,
            // ),
            // route(
            //     '/api/tags/{id}',
            //     // GET: ,
            //     // PATCH: ,
            //     // DELETE: ,
            // ),
            // route(
            //     '/api/{ipAddress}/ban',
            //     // POST: ,
            //     // DELETE: ,
            // ),
            route(
                '/api/users/{id}',
                GET: UserGet::class,
                // DELETE: , // TODO: admin, manager, protect admin
            ),
            route(
                '/api/users/{id}/settings',
                middleware: middlewares($requirePermissionUserEdit, $requireNotSelf),
                GET: UserSettingsGet::class,
                PATCH: UserSettingsPatch::class, // TODO: Return updated representation
            ),
            route(
                '/api/users/{id}/avatar',
                middleware: middlewares($requirePermissionUserUploadAsset, $requireNotSelf),
                POST: UserAvatarPost::class,
                DELETE: UserAvatarDelete::class,
            ),
            route(
                '/api/users/{id}/background',
                middleware: middlewares($requirePermissionUserUploadAsset, $requireNotSelf),
                POST: UserBackgroundPost::class,
                DELETE: UserBackgroundDelete::class,
            ),
            route(
                '/api/users/{id}/password',
                middleware: middlewares($requirePermissionUserEdit, $requireNotSelf),
                PUT: UserPasswordPut::class,
            ),
            route(
                '/api/users/{id}/authenticator-app',
                middleware: middlewares($requirePermissionUserEdit, $requireNotSelf),
                POST: UserAuthenticatorAppPost::class,
                DELETE: UserAuthenticatorAppDelete::class,
            ),
            route(
                '/api/users/{id}/api-key',
                middleware: middlewares(
                    $requireSettingEnableApiUser,
                    $requirePermissionUserEdit,
                    $requireNotSelf
                ),
                POST: UserApiKeyPost::class,
            ),
            route(
                '/api/users/{id}/api-key/{apiId}',
                middleware: middlewares(
                    $requirePermissionUserEdit,
                    $requireNotSelf
                ),
                DELETE: UserApiKeyDelete::class,
            ),
            route(
                '/api/users/{id}/albums',
                // TODO: Tags support
                GET: UserAlbumsGet::class,
                // POST: , // TODO: admin, manager
            ),
            route(
                '/api/users/{id}/files',
                // TODO: Tags support
                GET: UserFilesGet::class,
            ),
            route(
                '/api/users/{id}/search/files',
                middleware: $requireConditionSearchEnabled,
                GET: UserSearchFilesGet::class,
            ),
            route(
                '/api/users/{id}/search/albums',
                middleware: $requireConditionSearchEnabled,
                GET: UserSearchAlbumsGet::class,
            ),
            route(
                '/api/users/{id}/following',
                middleware: middlewares(
                    $requireSettingEnableFollowers,
                    // $requireUserAttributeIsNotPrivate
                ),
                GET: UserFollowingGet::class,
            ),
            route(
                '/api/users/{id}/followers',
                middleware: middlewares(
                    $requireSettingEnableFollowers,
                    // $requireUserAttributeIsNotPrivate
                ),
                GET: UserFollowersGet::class,
            ),
            route(
                '/api/users/{id}/follow',
                middleware: middlewares(
                    RequireAuthenticated::class,
                    $requireSettingEnableFollowers,
                    $requireUserAttributeIsNotPrivate
                ),
                PUT: UserFollowPut::class,
                DELETE: UserFollowDelete::class,
            ),
            route(
                '/api/users/{id}/liked/files',
                middleware: $requireSettingEnableLikes,
                GET: UserLikedFilesGet::class,
            ),
            route(
                '/api/users/{id}/liked/albums',
                middleware: $requireSettingEnableLikes,
                GET: UserLikedAlbumsGet::class,
            ),
            route(
                '/api/account',
                middleware: RequireAuthenticated::class,
                GET: AccountGet::class,
                // TODO: No email, username, password changes, no 2FA changes
                // TODO: No API key changes
                // TODO: Akismet check akismet->isSpam($POST['bio'], $POST['name'], $user['email'], $POST['website']); (endpoint /account/settings no aqui)
                // PATCH: , // TODO: restricted to owner
            )
            // route(
            //     '/api/account/permissions',
            //     // GET: ,
            // ),
            // route(
            //     '/api/account/notifications',
            //     // GET: ,
            // ),
            // route(
            //     '/api/account/avatar',
            //     // POST: ,
            //     // DELETE: ,
            // ),
            // route(
            //     '/api/account/background',
            //     // POST: ,
            //     // DELETE: ,
            // ),
            // route(
            //     '/api/following/files',
            //     middleware: middlewares(
            //         $requireSettingEnableFollowers,
            //         // $requireUserAttributeIsNotPrivate
            //     ),
            //     GET:
            // ),
            // route(
            //     '/api/following/albums',
            //     middleware: middlewares(
            //         $requireSettingEnableFollowers,
            //         // $requireUserAttributeIsNotPrivate
            //     ),
            //     GET:
            // ),
        );
    }
}
