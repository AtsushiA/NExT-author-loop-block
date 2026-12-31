=== NExT Author Loop Block ===
Contributors: next-season
Tags: block, author, user, profile, loop
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display a list of the site's authors with freely arranged blocks, like a Query Loop for users.

== Description ==

Add the "Author Loop" block and arrange the avatar, name, post count, biography and archive link of each author as you like. Core blocks such as Group and Columns can be used inside as well.

* Sort by number of posts, name or user ID.
* Limit the list to certain roles.
* Optionally show users without posts.
* Hide individual users.
* List or grid layout.

= Who is listed =

* Users with at least one published post. Password protected posts count, private posts and other post types do not.
* Users with the Subscriber role are never listed, even if they have other roles or posts.
* At most 50 users. Use the `next_author_loop_max_authors` filter to change this:

`add_filter( 'next_author_loop_max_authors', function () { return 100; } );`

= Privacy =

* "Users to hide" and the exclusion of subscribers only affect this list. Author archives and the WordPress REST API stay public.
* "Show users without posts" publishes the names and profiles of all users with the selected roles. Only subscribers are excluded, so be careful with custom roles such as shop customers.

= Permissions =

Only users who can list users (`list_users`, administrators by default) can change the role filter and "Show users without posts". For everyone else:

* The preview in the editor does not apply the role filter.
* The role settings are reset when such a block is copied to another post or restored from an older revision. Editing other parts of a post keeps them.

== Changelog ==

= 0.1.0 =
* Initial release.
