begin;
alter table tva_belge.parameter_chld     add ledger_id integer;

comment on column tva_belge.parameter_chld.ledger_id is 'null for all ledger, or jrn_def.jrn_def_id';


alter table tva_belge.parameter_chld     add constraint parameter_chld_jrn_def_jrn_def_id_fk         foreign key (ledger_id) references public.jrn_def (jrn_def_id) on delete cascade on update cascade;

insert into tva_belge.version(id,vdesc) values (5,'XML Declaration - add missing Listing Client + Restitution');
commit;