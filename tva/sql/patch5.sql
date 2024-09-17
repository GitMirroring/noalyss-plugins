begin;
alter table tva_belge.declaration_amount add ask_restitution smallint;
alter table tva_belge.declaration_amount add client_listing smallint;
ALTER TABLE tva_belge.declaration_amount ALTER COLUMN ask_restitution SET DEFAULT 0;
ALTER TABLE tva_belge.declaration_amount ALTER COLUMN client_listing SET DEFAULT 0;
update   tva_belge.declaration_amount  set ask_restitution=0,client_listing=0;
insert into tva_belge.version(id,vdesc) values (4,'XML Declaration - add missing Listing Client + Restitution');
commit;