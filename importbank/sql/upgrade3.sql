begin;

update menu_ref set me_menu='Import Banque' where me_code='IMPORTBANK';


alter tabler importbank.verion add v_comment text;

insert into importbank.version (values (3,'Change name');
commit;