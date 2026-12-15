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
use Chevereto\Legacy\Classes\Search;
use Chevereto\Legacy\Classes\UserService;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\G\redirect;
use function Chevereto\Legacy\G\safe_html;
use function Chevereto\Legacy\get_share_links;
use function Chevereto\Vars\post;
use function Chevereto\Vars\request;

return function (Handler $handler) {
    if ($handler::cond('search_enabled') == false) {
        $handler->issueError(404);

        return;
    }
    if (post() !== [] && ! $handler::checkCSRFToken()) {
        $handler->issueError(403);

        return;
    }
    if ($handler->isRequestLevel(4)) {
        $handler->issueError(404);

        return;
    } // Allow only 3 levels
    if (null === ($handler->request()[0] ?? null)) {
        $handler->issueError(404);

        return;
    }
    $logged_user = Login::getUser();
    UserService::statusRedirect($logged_user['status'] ?? null);
    if (! in_array($handler->request()[0], ['images', 'albums', 'users'])) {
        $handler->issueError(404);

        return;
    }
    $search = new Search();
    $search->q = request()['q'] ?? '';
    $search->type = $handler->request()[0];
    $search->request = request();
    $search->requester = Login::getUser();
    $search->build();
    if ($search->q === '') {
        redirect('', 302);

        return;
    }
    $safe_html_search = safe_html($search->display);

    $listing = new Listing();
    $listing->setParams(request());
    $listing->setTabs([
        'listing' => 'search',
        'basename' => 'search',
        'params' => array_filter([
            'q' => request()['q'] ?? null,
            'as_q' => request()['as_q'] ?? null,
            'as_epq' => request()['as_epq'] ?? null,
            'as_oq' => request()['as_oq'] ?? null,
            'as_eq' => request()['as_eq'] ?? null,
            'as_cat' => request()['as_cat'] ?? null,
            'as_stor' => request()['as_stor'] ?? null,
            'as_ip' => request()['as_ip'] ?? null,
            'page' => '1',
        ]),
        'params_remove_keys' => ['sort'],
    ]);
    $handler::setVar('list_params', $listing->params());

    try {
        $listing->setType($search->type);
        $listing->setWhere($search->wheres);
        $listing->setRequester(Login::getUser());
        foreach ($search->binds as $v) {
            $listing->bind($v['param'], $v['value']);
        }
        $listing->setOutputTpl($search->type);
        $listing->exec();
        $handler::setVar('listing', $listing);
    } catch (Exception) {
    }
    foreach ($listing->tabs() as &$v) {
        $v['current'] = $v['type'] == $search->type;
    }
    $meta_description = '';
    $meta_description = _s('Search results for %s');
    $handler::setVar('pre_doctitle', $search->q . ' - ' . _s('Search'));
    $handler::setVar('meta_description', sprintf($meta_description, $search->q));
    $handler::setVar('search', $search->display);
    $handler::setVar('safe_html_search', $safe_html_search);
    $handler::setVar('tabs', $listing->tabs());
    if ($handler::cond('content_manager')) {
        $handler::setVar('user_items_editor', false);
    }
    $handler::setVar('share_links_array', get_share_links());
    $handler::setVar('meta_robots', 'noindex, follow');
};
