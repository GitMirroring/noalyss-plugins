-- create schema

create schema skel;

create table skel.version (v_id int primary key, v_note text not null, v_date timestamp not null default now());

insert into skel.version(v_id,v_date) values (1,'Installation');


comment on table skel.version is 'table pour les version';
comment on column skel.version.v_note is 'Résumé de ce qui a été fait ';

-- toujours mettre des commentaires sur les objets crées
-- always comment DB objects
