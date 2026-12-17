create table zyjs.c2_posts_detail
(
    id         bigint auto_increment
        primary key,
    posts_id   bigint  default 0 not null,
    label      varchar(255)      null,
    value      varchar(255)      null,
    is_public  tinyint default 1 not null,
    href_url   varchar(255)      null,
    status     tinyint default 0 not null,
    position   int     default 0 not null,
    created_at datetime          null,
    updated_at datetime          null
);

create table zyjs.c2_posts_detail_lang
(
    id        bigint auto_increment
        primary key,
    entity_id bigint default 0 not null,
    language  varchar(6)       null,
    label     varchar(255)     null,
    value     varchar(255)     null
);

create table zyjs.c2_posts_progress
(
    id         bigint auto_increment
        primary key,
    posts_id   bigint  default 0 not null,
    timeline   datetime          null,
    stage      varchar(255)      null,
    detail     text              null,
    is_public  tinyint default 1 not null,
    position   int     default 0 not null,
    version    varchar(255)      null,
    status     tinyint default 0 not null,
    created_at datetime          null,
    updated_at datetime          null
);

create table zyjs.c2_posts_progress_lang
(
    id        bigint auto_increment
        primary key,
    entity_id bigint default 0 not null,
    language  varchar(8)       null,
    stage     varchar(255)     null,
    detail    varchar(255)     null
);

