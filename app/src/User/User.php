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

namespace Chevereto\User;

use Iterator;
use IteratorAggregate;

final class User implements IteratorAggregate
{
    public function __construct(
        public readonly int $album_count,
        public readonly string $album_count_label,
        public readonly ?UserAsset $avatar,
        public readonly ?UserBackground $background,
        public readonly ?string $bio,
        public readonly ?string $bio_linkify,
        public readonly ?string $bio_safe_html,
        public readonly int $connections_count,
        public readonly int $content_views,
        public readonly string $date,
        public readonly string $date_gmt,
        public readonly ?string $email,
        public readonly ?UserSocial $facebook,
        public readonly bool $file_meta_tag_camera_model,
        public readonly int $followers,
        public readonly int $following,
        public readonly int $id,
        public readonly int $image_count,
        public readonly ?string $image_expiration,
        public readonly bool $image_keep_exif,
        public readonly bool $is_admin,
        public readonly bool $is_manager,
        public readonly bool $is_private,
        public readonly ?string $language,
        public readonly int $liked,
        public readonly int $likes,
        public readonly ?string $name,
        public readonly bool $newsletter_subscribe,
        public readonly int $notifications_unread,
        public readonly string $palette_handle,
        public readonly string $registration_ip,
        public readonly int $role_bitmask,
        public readonly bool $show_nsfw_listings,
        public readonly string $status,
        public readonly string $timezone,
        public readonly ?UserSocial $twitter,
        public readonly string $username,
        public readonly ?string $website,
    ) {
    }

    /**
     * @return Iterator<string, mixed>
     */
    public function getIterator(): Iterator
    {
        foreach (array_keys(get_class_vars(self::class)) as $column) {
            $value = $this->{$column};
            yield $column => is_object($value) && is_iterable($value)
                ? [...$value]
                : $value;
        }
    }

    /**
     * @param array<string, string|int|null> $array
     */
    public static function fromArray(array $array): self
    {
        $arguments = [];
        foreach (array_keys(get_class_vars(self::class)) as $property) {
            if ($property === 'avatar' && is_array($array[$property])) {
                $array[$property] = new UserAsset(...$array[$property]);
            }
            if ($property === 'background' && is_array($array[$property])) {
                $array[$property]['medium'] = new UserAsset(...$array[$property]['medium']);
                $array[$property] = new UserBackground(...$array[$property]);
            }
            if ($property === 'twitter' && is_array($array[$property])) {
                $array[$property] = new UserSocial(...$array[$property]);
            }
            if ($property === 'facebook' && is_array($array[$property])) {
                $array[$property] = new UserSocial(...$array[$property]);
            }
            $arguments[$property] = $array[$property];
        }

        return new self(...$arguments);
    }

    public static function newGuest(): self
    {
        return new self(
            album_count: 0,
            album_count_label: '',
            avatar: null,
            background: null,
            bio: null,
            bio_linkify: null,
            bio_safe_html: null,
            connections_count: 0,
            content_views: 0,
            date: '',
            date_gmt: '',
            email: null,
            facebook: null,
            file_meta_tag_camera_model: false,
            followers: 0,
            following: 0,
            id: 0,
            image_count: 0,
            image_expiration: null,
            image_keep_exif: false,
            is_admin: false,
            is_manager: false,
            is_private: false,
            language: null,
            liked: 0,
            likes: 0,
            name: null,
            newsletter_subscribe: false,
            notifications_unread: 0,
            palette_handle: '',
            registration_ip: '',
            role_bitmask: 0,
            show_nsfw_listings: false,
            status: '',
            timezone: '',
            twitter: null,
            username: '',
            website: null,
        );
    }
}
