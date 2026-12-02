=== Author Bio ===
Requires at least: 6.0
Requires PHP: 7.4
Tested up to: 6.9
Stable tag: 1.7.1

Renders a full author page from an [author_bio] shortcode, backed by a
dedicated Author Profile admin screen linked to a WordPress user.

Managing Author Profiles requires its own capabilities, granted to
Administrators and Editors on activation; the Author role can publish posts
as usual but cannot create, edit, or link an Author Profile.

== Usage ==

Put the shortcode in a page, or in your theme's author.php:

[author_bio template=3]

Attributes:

template   - 1-10, or a slug (see Templates below). Default: 1 (settings).
user       - user ID, login, or nicename. Default: resolved from context.
id         - an Author Profile post ID, bypassing user resolution. Default: none.
count      - how many articles to list. Default: 6 (settings).
post_type  - comma-separated post types for the article list. Default: post (settings).
hide       - comma-separated sections to omit. Default: none.
others     - other-author cards; 0 disables. Default: 2.
nav        - more, pager, or none: which control sits under the article list.
             Default: whatever Authors -> Settings says.
paginate   - 1 or 0, the older spelling of nav="pager" / nav="none".
             An explicit nav wins over it.

Sections accepted by hide: stats, gallery, focus, edits, experience,
credentials, follows, others, pitch.

The author index:

[author_bio_list]                         every saved Author Profile, vertically
[author_bio_list template=7]              in that template's own index layout
[author_bio_list orderby="posts" order="desc"]
[author_bio_list count=10 heading="The desk"]

Attributes: template, count, orderby (name|posts|recent), order, stats,
heading, profiles, users. heading="none" removes the index's header element -
useful when a table-of-contents plugin is picking up its "Authors - 6" title,
since such plugins read the markup and a heading hidden with CSS is still
listed. There is a site-wide toggle for it in Authors -> Settings. Each of the ten templates has its own index view. Who appears
is set in Authors -> Settings -> Author index: all saved profiles, a chosen set
of users, or both.

Every index row carries the portrait, kicker, name, role and short line, plus
two figures derived from the author's real posts: articles published, and the
year of their earliest one. stats="0" hides both and skips the query.

Both shortcodes can emit schema.org JSON-LD - ProfilePage/Person for a profile,
ItemList for an index - derived only from fields that are filled in. This is off
by default and switched on in Authors -> Settings -> General, because an SEO
plugin such as Yoast or Rank Math already describes authors and two Person
graphs for one person is worse than one. The abio_schema_enabled filter
overrides the setting either way.

The article list carries one control, chosen in Authors -> Settings -> General,
and "Articles shown" is the page size either way:

Show more (the default) adds a button under the list. Pressing it fetches the
next articles and adds them to the list without leaving the page. While it is
fetching, the button says "Loading...", dims, and cannot be pressed again. Its
text is yours to set, in the same place. Where JavaScript does not run it stays a plain
link to the next page, so nothing becomes unreachable, and search engines follow
it as a link.

Newer / Older is the pager. It carries the page in the URL as ?abio_page=2, so
every page has its own address, and it replaces the list rather than adding to
it. Two [author_bio] blocks on one page share the variable and so turn together.

No control stops at the first few articles, which is what versions before 1.6.0
did.

Either control appears only once an author has published more than one page's
worth, and a page number past the end renders the last real page rather than an
empty section.

Templates:

1  classic-sidebar     - Editorial two-column with a sticky right rail
2  resume              - Full-height left sidebar, CV-style main column
3  editorial-masthead  - Centered masthead, narrow measure, gallery band
4  bento               - 12-column card grid
5  numbered-rail       - Sticky numbered navigation beside numbered sections
6  dossier             - Full-bleed dark header and footer
7  sports-desk         - Uppercase dark banner, boxed cards, box-score list
8  fintech             - Rounded product-UI cards, status pills
9  research-note       - Single paper sheet, numbered analyst sections
10 brand-feature       - Oversized hero, asymmetric gallery, dark statement band

Examples:

[author_bio]                              author resolved from the current archive
[author_bio template=3]                   pick one of ten layouts
[author_bio template="editorial-masthead"]
[author_bio user=12 count=8 post_type="post,review"]
[author_bio hide="experience,gallery" others=0]
