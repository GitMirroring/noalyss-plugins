begin;

create table tva_belge.declarant
(
    d_id          bigserial
        primary key,
    d_name        text    not null,
    d_street      text    not null,
    d_postcode    text    not null,
    d_city        text    not null,
    d_email       text    not null,
    d_phone       text    not null,
    d_vat_number  text    not null,
    d_countrycode char(2) not null

);

create table tva_belge.representative
(
    rp_id          bigserial
        primary key,
    rp_issued      text,
    rp_type        text,
    rp_name        text,
    rp_street      text,
    rp_postcode    text,
    rp_city        text,
    rp_email       text,
    rp_phone       text,
    rp_countrycode char(2) default NULL::bpchar
);

insert into tva_belge.version(id,vdesc) values (3,'XML Declaration - rewriting');
commit;