DEPEND_DOC = tva.adoc


LANGFR= -a lang=fr  -a chapter-signifier=Chapitre -a part-signifier=Partie  -a part-example=Exemple -a toc -a caution-caption=Attention

tva.html : $(DEPEND_DOC)

%.html:%.adoc
	asciidoctor --doctype=book $(LANGFR)   $<

clean:
	rm -fv tva.html
