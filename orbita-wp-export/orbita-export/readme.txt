=== Orbita Export ===
Exportuje články, stránky, kategórie a obrázky (náhľadový aj z textu) do ZIP súboru pre Orbita CMS.

Použitie: Nástroje -> Export do Orbity -> Stiahnuť export (ZIP).
V Orbite: Pluginy -> zapnúť "Import z WordPressu" -> ROZŠÍRENIA -> Import z WP -> nahrať ZIP.

Prenáša sa: názov, adresa (slug), obsah prevedený do Markdownu, dátum, stav, kategória,
náhľadový obrázok (aj popis), SEO titulok a popis (Yoast / Rank Math), pole "odpoveď"
(meta kľúč relife_answer; zmeniteľné filtrom orbita_export_answer_meta_key).
Vyžaduje PHP 7.4+ s rozšíreniami zip a dom.
