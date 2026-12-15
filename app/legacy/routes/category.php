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
use function Chevereto\Legacy\G\get_route_name;
use function Chevereto\Legacy\get_share_links;
use function Chevereto\Legacy\rich_text_html;
use function Chevereto\Legacy\rich_text_plain;
use function Chevereto\Vars\get;

return function (Handler $handler) {
    if (! $handler::cond('explore_enabled')) {
        $handler->issueError(404);

        return;
    }
    if ($handler->isRequestLevel(3)) {
        $handler->issueError(404);

        return;
    }
    $category = null;
    $categories = $handler::var('categories');
    $category_url_key = $handler->request()[0] ?? false;
    if (! $category_url_key) {
        $handler->issueError(404);

        return;
    }
    $category_url_key = urldecode($category_url_key);
    foreach ($categories as $v) {
        if ($v['url_key'] == $category_url_key) {
            $category = $v;

            break;
        }
    }
    if (! $category) {
        $handler->issueError(404);

        return;
    }
    $handler::setVar('pre_doctitle', $category['name']);
    $listing = new Listing();
    $listing->setParams(get());
    $listing->setTabs([
        'listing' => 'images',
        'basename' => get_route_name() . '/' . $category['url_key'],
        'params_hidden' => [
            'category_id' => $category['id'],
            'hide_banned' => 1,
        ],
    ]);
    $handler::setVar('list_params', $listing->params());
    $listing->setType('images');
    $listing->setCategory($category['id']);
    $listing->setRequester(Login::getUser());
    $listing->exec();
    $meta_description = rich_text_plain($category['description'] ?? null);
    $handler::setVar('category_description_html', rich_text_html($category['description'] ?? null, false));
    $handler::setVar('meta_description', $meta_description);
    $handler::setVar('category', $category);
    $handler::setVar('tabs', $listing->tabs());
    $handler::setVar('listing', $listing);
    $handler::setVar('share_links_array', get_share_links());
};
