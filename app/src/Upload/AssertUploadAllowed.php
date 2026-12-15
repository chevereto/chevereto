<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Upload;

use Chevere\Action\Action;
use Chevereto\Exceptions\PermissionException;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\getVariable;
use function Chevereto\Vars\env;

final class AssertUploadAllowed extends Action
{
    /**
     * @param array $user Uploader user row, empty for guests
     *
     * @throws PermissionException
     */
    public function __invoke(array $user): void
    {
        $isAdmin = (bool) ($user['is_admin'] ?? false);
        if (! (bool) env()['CHEVERETO_ENABLE_LOCAL_STORAGE']
            && getVariable('storages_active')->nullInt() === 0
        ) {
            throw new PermissionException('No storage available');
        }
        if ($isAdmin) {
            return;
        }
        if (! getSetting('enable_uploads')) {
            throw new PermissionException('Uploading is currently disabled');
        }
        if (getSetting('maintenance')) {
            throw new PermissionException('Uploading is not allowed during maintenance');
        }
        if ($user === []) {
            if (! getSetting('guest_uploads')
                || getSetting('website_privacy_mode') === 'private'
            ) {
                throw new PermissionException('Guest uploads are not allowed');
            }

            return;
        }
        if (getSetting('website_mode') === 'personal'
            && (int) getSetting('website_mode_personal_uid') !== (int) $user['id']
        ) {
            throw new PermissionException('Uploading is not allowed');
        }
    }
}
