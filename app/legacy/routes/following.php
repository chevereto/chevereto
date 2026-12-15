<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Chevereto\Legacy\Classes\Listing;
use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\cheveretoVersionInstalled;
use function Chevereto\Legacy\encodeID;
use function Chevereto\Legacy\G\redirect;
use function Chevereto\Legacy\get_share_links;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\headersNoCache;
use function Chevereto\Vars\get;

return function (Handler $handler) {
    if (version_compare(cheveretoVersionInstalled(), '3.7.0', '<')
        || ! getSetting('enable_followers')
    ) {
        $handler->issueError(404);

        return;
    }
    $logged_user = Login::getUser();
    if ($logged_user === []) {
        headersNoCache();
        redirect('login', 302);
    }
    if ($handler->isRequestLevel(2)) {
        $handler->issueError(404);

        return;
    }
    $where = <<<SQL
    WHERE follow_user_id=:user_id
    SQL;
    $listing = new Listing();
    $listing->setParams(get());
    $listing->setTabs([
        'listing' => 'images',
        'exclude_criterias' => ['most-oldest'],
        'params_hidden' => [
            'follow_user_id' => encodeID((int) $logged_user['id']),
        ],
    ]);
    $handler::setVar('list_params', $listing->params());
    $listing->setType('images');
    $listing->setRequester(Login::getUser());
    $listing->setWhere($where);
    $listing->bind(':user_id', $logged_user['id']);
    $listing->exec();
    $handler::setVar('pre_doctitle', _s('Following'));
    $handler::setVar('tabs', $listing->tabs());
    $handler::setVar('listing', $listing);
    if (isset($logged_user['is_content_manager']) && $logged_user['is_content_manager']) {
        $handler::setVar('user_items_editor', false);
    }
    $handler::setVar('share_links_array', get_share_links());
};
