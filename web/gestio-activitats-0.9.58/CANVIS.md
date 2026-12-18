# L'Aliança – Gestió d'Activitats · Canvis

## 0.9.58 (18/12/2026)
- Comanda de l'oficina: es pot lligar a la llista d'espera pel correu de la persona (per recuperar comandes cancel·lades per error).

## 0.9.57 (18/12/2026)
- Fitxa de la comanda de l'oficina (pendent): botó «Envia'm una prova del correu» al correu que indiquis, sense que el client rebi res. El correu pot portar una frase inicial (p. ex. disculpes) si la comanda es crea amb aquest text.

## 0.9.56 (18/12/2026)
- Comandes de l'oficina: error corregit. La revisió horària cancel·lava totes les comandes pendents de l'oficina encara que no haguessin arribat al termini (i avisava el client i la llista d'espera). Ara només cancel·la les que han passat del termini.

## 0.9.55 (16/12/2026)
- Comanda amb enllaç de pagament: si les entrades passen de l'aforament, aquest puja en la mateixa quantitat en crear la comanda (l'activitat segueix exhaurida: 498/498). Si la comanda es cancel·la, caduca o s'elimina sense pagar, l'aforament torna al valor d'abans. Queda anotat a la comanda.

## 0.9.54 (16/12/2026)
- Comanda amb enllaç de pagament: el correu amb l'enllaç (i en reenviar «Detalls de la comanda» des de la fitxa) ara surt amb la capçalera i els colors de l'Aliança, no amb els de la UPT.
- Fitxa de la comanda: el quadre «Entrades» passa a la columna principal (abans quedava tallat a la columna estreta). Si s'envia a la paperera una comanda de l'oficina sense pagar, les places s'alliberen.

## 0.9.53 (16/12/2026)
- Comanda amb enllaç de pagament (botó «💳 Comanda amb enllaç de pagament» a «Entrades i assistents»): l'oficina crea una comanda de WooCommerce amb entrades de l'activitat (tipus, quantitat, preu, despeses de gestió opcionals, assistents i DNI) i el client rep el correu de WooCommerce amb l'enllaç per pagar i el termini (12 h – 7 dies, mai més enllà de l'inici). Les places queden retingudes com a «pendent de pagament» encara que l'activitat estigui exhaurida (no cal ampliar l'aforament i el web la segueix mostrant exhaurida). En pagar: entrades vàlides, QR, PDF, correu i punts, com una compra del web. Si no paga a temps, la comanda es cancel·la i les places s'alliberen (revisió cada hora). Un pagament fallit dins del termini no allibera les places.
- Llista d'espera: al formulari es pot triar una persona de la llista (omple nom, correu, mòbil i quantitat). Mentre té la comanda queda «Avisada» (no rep avisos de revenda); quan paga, «Ha comprat»; si no paga, «No ha comprat a temps».
- Fitxa de la comanda: les entrades es poden editar (nom, DNI i correu). L'entrada canviada rep un codi QR nou (l'antic deixa de servir) i s'envia al correu nou, només amb les seves entrades. Queda anotat a la comanda i a l'entrada. Si l'entrada és de soci, avisa si el nou titular no consta com a soci.
- Avís a la fitxa de la comanda si s'hi ha afegit a mà el producte d'entrades (no genera entrades).

## 0.9.49 (12/12/2026)
- Avisos de venda: les entrades en revenda (reservades per a la llista d'espera) compten com a venudes, i amb llista d'espera o revenda en marxa els llindars no es rearmen. Així l'avís «Exhaurides» ja no es repeteix a cada revenda.
- Revenda: l'oficina ja no rep un correu «Revenda feta» a cada venda; només si la devolució automàtica falla i cal fer-la a mà.
- Resum setmanal d'entrades (dilluns a les 8 h, a les adreces dels avisos generals): per a cada activitat amb venda pròpia que encara no ha passat, venudes en total i aquesta setmana, revenudes, retornades, llista d'espera, pendents i ingressos. Si no hi ha cap activitat oberta, no s'envia.
- Informe de l'activitat (el dilluns següent a les 8 h, a les adreces de l'avís de venda de l'activitat o les generals): assistents (han entrat / vàlides, per tipus i origen), retornades, revenudes, persones de la llista d'espera sense entrada, i diners de les comandes del web: cobrat, retornat, comissions de Stripe (_stripe_fee) i net. S'envia un sol cop per activitat.
- A «Entrades i assistents», botons «Envia'm l'informe» (activitats passades) i «Envia'm el resum setmanal» per rebre'ls al moment al propi correu.

## 0.9.48 (11/12/2026)
- Carnet de Junta i staff: tot el carnet daurat (Junta, text fosc) o morat (Staff) i la franja de baix vermella i una mica més gran. El lector de la porta no canvia.

## 0.9.47 (11/12/2026)
- Porta: com a les stories, mantenint el dit a la pantalla el compte enrere del carnet s'atura (el botó diu «Següent (aturat)») i continua en deixar-la; barra de progrés a dalt.

## 0.9.46 (11/12/2026)
- Porta: el resultat «Soci/a d'alta» d'un carnet es queda 10 s a la pantalla, amb el compte enrere al botó «Següent (10)», que el tanca abans si cal.

## 0.9.45 (11/12/2026)
- Junta i staff: la franja del carnet i de la porta inclou el càrrec si n'hi ha (p. ex. «★ JUNTA · PRESIDENTA · Accés lliure a totes les activitats»). Cal L'Aliança – Socis 2.3.0.

## 0.9.44 (11/12/2026)
- Junta i staff: al carnet de l'àrea privada, franja daurada «★ JUNTA · Accés lliure a totes les activitats» o morada «★ STAFF · …» a tot l'ample, si la persona és a Eines → Junta i staff (L'Aliança – Socis 2.2.0) i no ha passat la data de fi.
- Porta: en llegir el carnet, la mateixa franja al resultat (no es registra cap entrada).

## 0.9.43 (08/12/2026)
- Revenda: termini per activitat (`lxr_limit`, meta `_lxr_limit` o llista al codi). Revetlla de Cap d'Any (14075): es pot tornar i recomprar fins al 30/12/2026 a les 20:00. Per defecte, 2 h abans.

## 0.9.42 (07/12/2026)
- Entrades nominals: casella «Menor de 14 anys (no té DNI)» a cada assistent; amb la casella no es demana el DNI.
- Entrades de soci: l'enllaç per validar amb el nom i els cognoms també esmenta els menors de 14 anys.

## 0.9.41 (07/12/2026)

- Porta: la pantalla de resultat queda per sobre del bàner «Instal·la el lector».

## 0.9.40 (07/12/2026)

- Porta: el menú «⋯» queda per sobre del títol; el número del comptador en DM Sans (el 0 de Dela Gothic semblava una O); pestanyes alineades amb la capçalera en pantalles amples.

## 0.9.39 (07/12/2026)

- Porta: redisseny de l'app. Capçalera amb la marca i «Control d'entrades»; nom de l'activitat gran (Dela Gothic One) amb data i hora, i «Canvia d'activitat» només si n'hi ha més d'una; comptador gran amb «En falten N» i barra de progrés.
- Incidència com a botó discret a dalt; la sessió i «Tanca la sessió» passen al menú «⋯».
- Colors: el groc de la marca per al que es toca; verd, taronja i vermell només per als resultats. Pestanyes «Escaneja» / «Busca per nom» sense emojis.
- Càmera: avís clar quan no hi ha permís, amb «Torna-ho a provar»; camp de codi amb etiqueta. Cerca: «Ha entrat HH:MM» + «Desfés» i textos d'estat buit.

## 0.9.38 (07/12/2026)

- Porta: el comptador es refresca cada 2 s (abans 10 s), sense encavalcar peticions; també en tornar a la pestanya, en recuperar la connexió i en recuperar el focus.

## 0.9.37 (07/12/2026)
- Control d'entrades: botó «Surt» per tancar la sessió al mòbil i nom de qui té la sessió oberta.
- Control d'entrades: botó «💬 Incidència» que obre un WhatsApp amb l'activitat i l'hora ja escrits. El número es canvia a Configuració → «Control d'entrades a la porta» (si és buit, el botó no surt).
- Diversos mòbils alhora: el comptador «han entrat» s'actualitza sol cada 10 segons i en tornar a l'app, i un mateix QR llegit a dos mòbils al mateix moment només dona «Endavant» a un.

## 0.9.36 (06/12/2026)
- Revenda d'entrades amb llista d'espera integrada a l'extensió (abans era un fragment de Code Snippets). Mateixes taules i dades.
- «Llistes d'espera» es pot filtrar per activitat i a «Entrades i assistents» hi ha un botó «Llista d'espera (N)» quan l'activitat està exhaurida o té gent esperant.
- La pantalla de llistes d'espera ara la veu qui pot gestionar entrades (abans, qualsevol editor).

## 0.9.33 (04/12/2026)
- Punts: als moviments de l'àrea privada surt el nom de l'activitat (o del val regal) en lloc del número de comanda.

## 0.9.32 (04/12/2026)
- Carnet de soci/a: logo més gran.

## 0.9.31 (04/12/2026)
- Àrea privada més clara: cada apartat en una targeta amb icona i una frase que explica què és. Ordre: entrades (destacades), carnet i punts, comunicats, comandes i les meves dades.
- Carnet de soci/a nou: format targeta (horitzontal), fons vermell de l'Ateneu, logo sobre blanc perquè es vegi bé, nom, número i QR.
- Escàner de la porta: en llegir el carnet d'un soci/a sense correu a la base de socis, avisa que cal demanar-li.

## 0.9.30 (04/12/2026)
- Àrea privada: filtre «lga_area_privada_socis» per afegir apartats per a socis/es (comunicats i assemblees) i enllaç «Comunicats» al menú de la pàgina.

## 0.9.29 (04/12/2026)
- Fitxa de l'activitat: el cartell es veu en el seu format (4:5 o 1:1) en lloc de retallat en quadrat. Els més allargats que 4:5 es retallen a 4:5 i els horitzontals a 1:1.

## 0.9.28 (03/12/2026)

- Entrades i assistents: la llista ja no mostra les activitats que són a la paperera ni les marcades «No cal entrada» sense cap entrada vàlida.

## 0.9.27 (03/12/2026)
- App de la porta: es diu «Control d'entrades» (a la pantalla d'inici i a l'iPhone) i el fons de la pantalla d'arrencada és blanc, perquè el logo negre es vegi. En obrir l'app, pantalla blanca de benvinguda amb el logo, «Control d'entrades» i el nom de l'Ateneu.

## 0.9.26 (03/12/2026)
- Avisos de venda: a «Venda d'entrades» de cada activitat, «Avisa'm quan quedin» (un o més nombres, p. ex. 50, 10, 0) i «Envia l'avís a» (adreces separades per comes; buit = les dels avisos generals). Quan les entrades que queden (aforament − venudes) arriben al llindar, s'envia un correu amb el recompte, el desglossament per tipus i l'enllaç a la llista. Compta la venda al web, les entrades afegides a mà i les importades. Cada llindar s'avisa un cop; si per devolucions tornen a quedar-ne més, es rearma.

## 0.9.25 (03/12/2026)
- L'opció de venda «Entrapolis» passa a dir-se «Venda externa» (serveix per a qualsevol plataforma: Entrapolis, web d'inscripcions de l'Ajuntament…). Al web públic, sota el botó, ara diu «Venda externa». El valor intern no canvia: les activitats existents continuen igual. La importació de llistes d'Entrapolis no canvia.

## 0.9.24 (03/12/2026)
- Punts de socis: botó per sumar les compres des de l'1 de setembre (sense enviar vals) i llista de vals pendents amb botó per crear-los i enviar-los.

## 0.9.23 (03/12/2026)
- Punts per temporada (setembre de l'any N – agost de l'any N+1). Cada 100 punts d'una temporada, val de 5 € vàlid fins al 31 de desembre de l'any N+1. L'àrea privada mostra la temporada actual i l'administració té un selector de temporada.

## 0.9.22 (03/12/2026)
- Adreça curta del lector: lalianca.cat/porta (i lalianca.cat/porta/ID per obrir una activitat concreta).

## 0.9.21 (03/12/2026)
- El lector de la porta es pot instal·lar com una app al mòbil (PWA): icona a la pantalla d'inici, pantalla completa i avís si no hi ha connexió. Botó «Instal·la» a Android i instruccions a l'iPhone.

## 0.9.20 (03/12/2026)
- Àrea privada: carnet de soci/a digital (nom, núm., estat) amb QR signat. L'escàner de la porta el reconeix: «Soci/a d'alta», «de baixa» o «carnet no vàlid».
- Programa de punts per a socis/es d'alta (pel correu de compra a la base de socis): 1 punt per euro en entrades (sense despeses de gestió) i vals regal. Cada 100 punts, codi de 5 € (12 mesos, un sol ús, per al seu correu) enviat automàticament per correu. Es treuen si la comanda es retorna o es cancel·la.
- Saldo, barra de progrés, vals i moviments a l'àrea privada. WooCommerce → Punts de socis: saldos i ajust manual.

## 0.9.19 (03/12/2026)
- L'adreça antiga /les-meves-entrades/ redirigeix a l'àrea privada.

## 0.9.18 (03/12/2026)
- «Les meves entrades» passa a ser l'«Àrea privada» (/area-privada/): les meves dades (de la darrera compra), soci/a (núm., nom, alta/baixa i enllaç a socis.lalianca.cat), entrades i comandes de la botiga (amb estat, total i enllaç per veure-les). Hi poden entrar també els correus amb comandes o de socis.

## 0.9.17 (03/12/2026)
- «Les meves entrades»: els botons agafen el vermell de l'Ateneu encara que el tema hi apliqui el seu estil.

## 0.9.16 (03/12/2026)
- Nova pàgina «Les meves entrades» (shortcode [lga_meves_entrades], pàgina /les-meves-entrades/): el comprador escriu el correu de compra, rep un codi temporal de 6 xifres (15 minuts) i veu totes les seves entrades amb el QR i el PDF. Sessió oberta 30 dies al dispositiu. Límits d'intents per IP i per correu; no revela si un correu té entrades.
- Si el correu és d'un soci/a, es mostren el número, el nom i si està d'alta, amb enllaç a l'àrea de soci/a.
- Enllaç a «Les meves entrades» al correu de les entrades i a la pàgina de cada compra.

## 0.9.15 (01/12/2026)
- Correu de les entrades al mòbil: a la franja vermella, «Ateneu L'Aliança de Lliçà d'Amunt» i «Vàlida per a 1 persona» un a sota de l'altre i centrats.

## 0.9.14 (01/12/2026)
- Correu de les entrades al mòbil: la informació de l'activitat sota el cartell queda centrada, com la de sota el QR.

## 0.9.13 (01/12/2026)
- Correu de les entrades al mòbil: el cartell també ocupa tot l'ample i la informació de l'activitat (tipus, títol, data, hora i lloc) queda a sota. El cartell s'envia en mida gran perquè es vegi nítid.

## 0.9.12 (01/12/2026)
- Correu de les entrades: al mòbil el QR ocupa tot l'ample de l'entrada i les dades de l'assistent queden a sota. El PNG del QR es genera més gran perquè es vegi nítid. A l'ordinador i al PDF no canvia res.

## 0.9.11 (01/12/2026)
- Compra d'entrades de soci: només cal escriure el DNI. Es comprova al moment i surt «✓ Soci/a: Nom I. I.» (només inicials dels cognoms); el nom complet s'agafa de la base de socis i es desa a l'entrada. Límit de 30 comprovacions per IP cada 15 minuts.
- Si a l'Ateneu no hi ha el DNI del soci, enllaç per validar-se amb el nom i els cognoms (com abans).
- Completa els DNI: tolera la lletra mal picada a la base de socis (es fa servir la correcta).

## 0.9.10 (30/11/2026)
- Completa els DNI: arregla els noms de la base de socis que arriben mal codificats (accents com «Puntí») i accepta un segon nom a l'entrada si coincideixen nom, primer i segon cognom (p. ex. «Biel Josep Crespo Iglesias»).

## 0.9.9 (30/11/2026)
- Entrades: botó «Completa els DNI des de la base de socis». Per a les entrades sense DNI (p. ex. importades d'Entrapolis) busca el nom a la base de socis (sense accents, majúscules, guionets ni la «i» entre cognoms) i, si la coincidència és única, desa el DNI emmascarat. Avisa dels no trobats i dels noms repetits.

## 0.9.8 (30/11/2026)
- Escàner de la porta: surten les activitats que comencen en les 36 hores següents i no fa més de 6 hores que han acabat (abans, totes les que començaven d'ahir a demà, i les ja acabades hi continuaven sortint).

## 0.9.7 (30/11/2026)
- Finestra de compra d'entrades: camp «Codi de descompte o val regal». S'aplica a la cistella en prémer «Paga»; si no és vàlid, l'error surt al mateix camp.

## 0.9.6 (30/11/2026)
- Rol nou «Entrades (taquilla i porta)»: llista d'entrades, invitacions, reenviaments i escàner de la porta, res més.
- Els usuaris que només gestionen entrades (aquest rol i «Control d'accés (porta)») en entrar van directament a la pàgina d'entrades (o a l'escàner) i no veuen la resta del tauler.

## 0.9.5 (30/11/2026)
- Codis de descompte (cupons de WooCommerce) a la compra d'entrades: el descompte també rebaixa les despeses de gestió en la mateixa proporció; amb un codi del 100% l'entrada surt a 0 € i no es demana targeta.
- Cada entrada guarda el preu i les despeses realment pagats (després del descompte): les xifres d'ingressos i les devolucions quadren.
- Per fer un codi només per a una activitat: al cupó, «Productes» → «Entrades: nom de l'activitat».

## 0.9.4 (30/11/2026)
- Entrades: si el primer pagament falla i el client torna a provar i paga, les entrades es reactiven soles (abans es quedaven anul·lades tot i estar la comanda pagada).
- Les entrades anul·lades automàticament (caducades, pagament fallit o comanda cancel·lada) es reactiven si la comanda acaba pagada; les anul·lades a mà, no.
- Botó «Reactiva» a la llista d'assistents per a les entrades anul·lades d'una comanda pagada (o afegides a mà).

## 0.9.3 (25/11/2026)
- Llistat d'activitats: l'etiqueta de venda segueix el que hi ha triat a «Com es venen» (abans deia «Entrapolis» només perquè hi havia un enllaç desat).
  - Venda al web: **«Venda web · 45 / 300»** (o «Exhaurides»); reserves: «Reserves · 12 / 80»; Entrapolis amb llista importada: «Importades · 23».
  - En passar-hi el ratolí, detall per tipus, ingressos i pendents de pagament; en fer-hi clic, la llista d'assistents.
- «Banner» passa a dir «Amb banner» / «Sense banner», amb una explicació en passar-hi el ratolí.

## 0.9.2 (24/11/2026)
- **Importació de l'exportació d'Entrapolis tal com es baixa** («inscripcions_event_….csv», codificació de Windows): reconeix «Tipus d'entrades», «# entrades» (crea tantes entrades com indica), «Preu actual» i «Preu pagat» (la diferència es desa com a despeses de gestió), «Codi de pagament», «Estat» (les anul·lades o no pagades no s'importen) i «Codi validat?» (les ja validades queden com a «ha entrat»).
- Les entrades de tipus «soci/a» queden marcades com a entrades de soci encara que l'activitat no tingui aquest tipus configurat.
- **Es pot tornar a importar el fitxer actualitzat**: les vendes que ja hi són (mateix codi de pagament) no es dupliquen.
- Les preguntes llargues del formulari d'Entrapolis (p. ex. «Ets soci/a…? … DNI») ja no es confonen amb la columna del DNI.

## 0.9.1 (24/11/2026)
- **Cistella: la quantitat d'entrades ja no es pot canviar** (tampoc a la cistella i la caixa de blocs de WooCommerce). Només es pot esborrar. Si algú la força, es torna a posar la triada i surt l'avís «Per canviar les entrades, buida la cistella i torna-les a triar a la pàgina de l'activitat». Els cursos de la UPT no canvien.

## 0.9.0 (24/11/2026)
- **Despeses de gestió** a la venda d'entrades: per activitat (caixa «2. Preu i entrades») o per defecte (Configuració). Import fix per entrada i/o percentatge del preu.
  - *Incloses al preu*: el preu no canvia; es diu quina part són despeses.
  - *A part*: se sumen en pagar, com a línia «Despeses de gestió» de la comanda.
  - Mai a les entrades gratuïtes ni a les reserves. Es mostren a la finestra de compra, al carretó, a la comanda, al correu i a la pàgina de gràcies.
  - Cada entrada en guarda l'import; l'administració mostra el total de despeses de l'activitat.
  - En retornar una entrada, per defecte les despeses no es retornen (opció a Configuració per retornar-les).

## 0.8.1 (24/11/2026)
- Correus de WooCommerce de comandes de l'Ateneu (també «Nova comanda» per a l'admin) amb la mateixa plantilla que el correu d'entrades.

## 0.8.0 (24/11/2026)
### Fitxa de l'activitat
- **Caixa nova «2. Preu i entrades»**: reuneix el preu (Sense preu, Entrada lliure, Taquilla inversa, Amb preu), com es venen les entrades (Entrapolis · Al web amb targeta · Reserva gratuïta · No cal entrada), l'enllaç d'Entrapolis, la **prevenda per a socis** (abans una caixa a part del connector de validació) i la configuració de la venda al web.
- Fora la pestanya «Venda d'entrades» de Gestió interna i la secció «Cost de l'esdeveniment» de TEC.
- La caixa 5 passa a ser «6. Suports i col·laboracions» (només Amb el suport de / Col·labora). Caixes renumerades: 1 Data, hora i lloc · 2 Preu i entrades · 3 Imatges · 4 Resum curt · 5 Categories · 6 Suports.
- Tipus d'entrada en targetes adaptables: ja no desborden la caixa. Botó «Copia els preus de dalt».

### Entrades amb la marca de l'Ateneu
- **Correu propi de l'Ateneu** (logo, color, remitent «Ateneu L'Aliança»), ja no la plantilla de WooCommerce de la UPT. Cada entrada té aspecte d'entrada: cartell, data/hora/lloc, perforació, QR i banda de l'Ateneu. Inclou el resum de la compra.
- **QR visibles a tots els clients de correu**: ara són imatges enllaçades (`/?lga_qr=…`, signades) en lloc d'incrustades.
- **PDF de les entrades** (un full per entrada, amb logo i cartell; QR vectorial): adjunt al correu i descarregable des de la pàgina de gràcies i de «Les teves entrades» (`&pdf=1`).
- **Pàgina «comanda rebuda» pròpia** per a les comandes d'entrades: confirmació, botó PDF, entrades amb QR i resum. Si el pagament encara no s'ha confirmat, espera i es recarrega sola.
- El **producte de WooCommerce** de cada activitat agafa la imatge principal de l'activitat (i es manté sincronitzada).

### Ateneu i UPT separats a WooCommerce
- Cada comanda es marca com a **Ateneu, UPT o mixta** (entrades + categories de producte de l'Ateneu triades a Configuració).
- Els avisos interns (comanda nova, cancel·lada, fallida) de l'Ateneu van a **admin@lalianca.cat** (configurable), no al correu de la UPT. Les mixtes, a tots dos.
- Tots els correus de WooCommerce de comandes de l'Ateneu (també l'avís intern «Nova comanda») fan servir la mateixa plantilla que el correu d'entrades: fons clar, targeta blanca, logo, línia de color i peu de l'Ateneu. En una compra d'entrades, el client només rep el correu d'entrades (opció per rebre també el de WooCommerce).
- Llistat de comandes: columna i filtre «Entitat».
- Configuració: logotip per a correus i PDF (per defecte, el del tema), remitent, peu, correu d'avisos i categories de producte de l'Ateneu.

## 0.7.0 (24/11/2026)
### Venda d'entrades pròpia (substitut d'Entrapolis)
- **Nova pestanya «Venda d'entrades»** a cada activitat: Entrapolis (com fins ara), *Venda al web* (targeta via WooCommerce + Stripe), *Reserva gratuïta* (amb aforament) o *Sense entrada*.
- **Tipus d'entrada** (Socis, General…) amb preu, «només socis», dates d'inici/fi (prevenda per a socis), quota i màxim per soci. Aforament total i màxim per compra.
- **Entrades nominals** opcionals: nom, cognoms i DNI de cada assistent; les de soci es validen amb la llista de socis (DNI o, si no en tenim, nom i cognoms). Un DNI = una entrada per activitat.
- **Compra**: finestra a la fitxa de l'activitat → carretó → pagament de WooCommerce. Les entrades queden *pendents* fins que Stripe confirma el pagament; si en 60 min no es paga, s'alliberen.
- **Correu amb un QR per entrada** i pàgina «Les meves entrades» (enllaç privat). També surten a la pàgina de gràcies i al correu de la comanda.
- **Devolucions només des de l'administració**: es pot retornar una sola entrada (reemborsament parcial automàtic a Stripe) o marcar-la retornada sense diners. Els reemborsaments fets des de WooCommerce també s'apliquen a les entrades.
- **Esdeveniments → Entrades**: llistat d'activitats amb venda, llista d'assistents (cerca, filtres, entrada manual, desfer, reenviar, anul·lar), llista imprimible i exportació CSV.
- **Afegir entrades a mà o importar-les** (taquilla, Entrapolis, invitacions): de cop o des d'un Excel/CSV (detecta les columnes Nom, Cognoms, DNI, Email, Tipus, Preu, Localitzador en català o castellà). Opcionalment s'envia el QR per correu.
- **Escàner per a la porta** (`/?lga_porta=1`): càmera del mòbil, pantalla verda/taronja/vermella amb so i vibració, desfer, codi a mà i pestanya de cerca per nom. Funciona també per a activitats d'Entrapolis amb la llista importada.
- **Rol nou «Control d'accés (porta)»**: només pot fer servir l'escàner.
- Seguretat: els DNI no es desen mai en clar (resum HMAC + màscara •••••678Z); límit d'intents fallits per IP; el QR es genera al servidor (sense serveis externs).
- Configuració → nou camp «Condicions de venda».

## 0.6.4 (28/10/2026)
- **Correcció: la data no es desava** en activitats amb contingut de blocs (les importades). The Events Calendar, amb l'opció "editor de blocs per a esdeveniments" activada, no desa la data, l'hora, el lloc ni el preu del formulari clàssic si l'activitat té blocs. Ara el connector els desa amb la funció oficial de TEC (`Tribe__Events__API::saveEventMeta`) quan es fa servir l'editor clàssic.

## 0.6.3 (27/10/2026)
- **Activitats amb contingut de blocs** (p. ex. les importades amb TEC): la fitxa no sortia perquè TEC fa servir la seva plantilla de blocs, que no té els ganxos de la clàssica. Ara el connector munta la pàgina igual (capçalera, cartell + fitxa, descripció, suports, galeria) i deixa de generar els blocs de TEC que la fitxa substitueix (data, detalls, lloc, "Afegeix al calendari", preu, organitzador, categoria, etiquetes, imatge destacada). Protegit perquè la fitxa no entri en altres usos del contingut (SEO, enllaços de calendari).
- Preus antics sense etiquetes ("1 - 10"): a la fitxa surt "1 – 10 €" en lloc de dues línies "Entrada".

## 0.6.2 (27/10/2026)
- Llistat d'activitats: la columna "Estat" ocupava massa i deixava el títol estretíssim (i les files molt altes). Ara el títol té el 26% i l'estat el 16%; el preu hi surt en versió curta i l'acció de fila "Desa com a plantilla" es diu "Plantilla".

## 0.6.1 (27/10/2026)
- Mòbil: no es mostra la imatge horitzontal de capçalera; només el cartell quadrat, a l'amplada de la pantalla (màx. 420 px). Si l'activitat no té cartell (o no s'ha de mostrar), la capçalera continua sortint.

## 0.6.0 (27/10/2026)
### Nova maquetació de la pàgina de l'activitat
- **Capçalera** de l'amplada del contingut (no de banda a banda), sota el títol, sense text superposat: el banner o, si no n'hi ha, la part central de la imatge principal retallada en horitzontal (3:1; 2:1 al mòbil), sense estirar-la.
- **Cartell petit a l'esquerra** (s'amplia en clicar-lo) i, al costat, la **fitxa d'informació**: Quan, On (amb "Com arribar-hi"), Preu, Organitza, Categoria, botó de compra i "Afegeix al calendari" (Google / .ics). Al mòbil, cartell petit a sobre i fitxa a sota.
- S'amaguen la línia de data/preu sota el títol, el bloc "Detalls" i el mapa de TEC i el desplegable "Afegeix al calendari" (la fitxa els substitueix).
- **Botó de compra** més gran, en majúscules i amb icona d'entrada; a amplada completa al mòbil.
- **Galeria** al final de tot de la pàgina.
- Dates en català ("Dissabte 31 d'octubre", "20 h – 23.30 h").
- Configuració: opció "Capçalera" (sota el títol, per defecte / banner a tota l'amplada). L'opció de text sobre el banner només surt a l'editor en el mode a tota l'amplada.
- La casella del cartell ("Mostrar el cartell petit al costat de la informació") ara funciona també sense banner.

## 0.5.0 (27/10/2026)
- **Galeria d'imatges** a la caixa "2. Imatges de l'activitat": tantes imatges com calgui, afegides des de la mediateca (selecció múltiple), reordenables arrossegant i amb botó per treure'n.
- A la web: secció "Imatges" en graella (s'adapta a 1, 2 o més fotos) després del bloc d'Entrades, i visor a pantalla completa amb fletxes, teclat (← → Esc), lliscament al mòbil, comptador i peu de foto. Sense JavaScript, cada miniatura obre la imatge gran.
- Text alternatiu: el de cada imatge a la mediateca; si no en té, el peu de foto o "Títol – imatge N de M".
- Duplicar copia la galeria; les plantilles no (les fotos són d'una edició concreta).
- Codi curt `[lga_galeria]` per a temes amb plantilla pròpia. Nova metadada: `_lga_galeria`.

## 0.4.1 (27/10/2026)
- Peu de la pàgina en dos camps:
  - **Amb el suport de:** amb casella per amagar-lo sense perdre el text. Per defecte: "Ajuntament de Lliçà d’Amunt, Diputació de Barcelona, Generalitat de Catalunya" (configurable).
  - **Col·labora:** opcional; si n'hi ha més d'una (separades per comes o "i"), surt "Col·laboren:".
- Les activitats antigues mantenen el seu text de suport (es desa igual que feia l'snippet, a `_text_suport_alianca`). Noves metadades: `_lga_suport_mostrar`, `_lga_collabora`.

## 0.4.0 (27/10/2026)

### Substitueix l'snippet "Configuració Entrapolis i Suports"
- Caixa nova **5. Venda d'entrades i suports**: enllaç d'Entrapolis (amb botó "Prova l'enllaç") i text de suport (es proposa el text per defecte a les activitats noves; buit = no surt). Fa servir les mateixes metadades que l'snippet (`_url_compra_entrapolis`, `_text_suport_alianca`): les activitats antigues no es toquen.
- Mentre l'snippet estigui actiu, el connector n'anul·la la caixa, el desat i la sortida al web, i avisa que ja es pot desactivar.
- L'antic camp d'enllaç de la pestanya interna "Venda d'entrades" s'ha unificat amb aquest; els valors que només eren allà s'hi copien en actualitzar.

### Frontend
- Bloc **Entrades** després de la descripció: llista de preus (de "Preus amb format fix"), nota i botó de compra en HTML (substitueix la imatge PNG). Quan l'activitat ja ha passat, el botó desapareix.
- Botó de compra també dins el banner (si té text superposat) o sota el títol (si no hi ha banner).
- Text de suport amb línia separadora.
- L'enllaç de compra s'afegeix a les dades estructurades de l'esdeveniment (Google).
- Configuració: text de suport per defecte, text del botó i color principal.

## 0.3.0 (27/10/2026)

### Nou
1. **Duplicar activitat**: enllaç "Duplica" al llistat i a la caixa Publicar. Crea un esborrany idèntic (imatges, categoria, lloc, preus, tasques internes sense fer). No copia la valoració, l'enllaç d'Entrapolis ni el producte WooCommerce. Fins que no se'n canvia la data, surt un avís i la llista de comprovació no deixa la data com a bona. En canviar la data, les dates límit de les tasques es mouen els mateixos dies.
2. **Preus amb format fix** (dins "1. Data, hora, lloc i preu"): Sense preu / Entrada lliure / Taquilla inversa / Amb preu. Línies de concepte + import, botons d'omplir ràpid (Socis/No socis, Anticipada/Taquilla, combinació completa), nota opcional i previsualització. Al web es mostra el text complet ("Anticipada socis 1 € · Taquilla no socis 10 €"); al camp de cost de TEC hi va el rang numèric ("1 - 10"). Les activitats antigues interpreten el cost que tenien.
3. **Valors per defecte** (Esdeveniments → Configuració L'Aliança): lloc, organitzador i horari d'una activitat nova.
4. **Llistat d'activitats**: miniatura i columna "Estat" (banner, preu, tasques de comunicació fetes/vençudes, còpia pendent de data, sense imatge) i filtre "Què falta".
5. **Plantilles de cicle**: "Desa com a plantilla" des del llistat o l'editor; pantalla Esdeveniments → Plantilles per crear una activitat triant només el dia; selector de plantilla a "Afegeix activitat". Les dates límit de les tasques es recalculen.
6. **Imatges**: mida màxima en pujar (2400 px per defecte) i qualitat JPEG 82, configurables. Camp de text alternatiu a la imatge principal i a la llista de comprovació.
7. **Avisos de tasques internes**: giny al tauler ("Activitats: aquesta setmana") i correu diari a les 8 h amb les tasques vençudes o que vencen aviat. Destinataris configurables; si el responsable coincideix amb un usuari del web, també rep les seves. Suggeriments d'usuaris al camp "Responsable".
8. **Calendari intern** (Esdeveniments → Calendari intern): vista mensual amb publicades, esborranys i què hi falta; "+" a cada dia per crear-hi una activitat amb la data ja posada. A mòbil es veu com a llista.
9. **Importa programació** (Esdeveniments → Importa programació): .xlsx o .csv, detecció automàtica de la fila de capçalera i de les columnes, revisió fila per fila amb avisos (data o hora no reconeguda, lloc no trobat, ja existeix) i creació d'esborranys amb l'API oficial de TEC. Crea les categories que faltin.

### Notes tècniques
- Duplicar, plantilles i importació creen les activitats amb `tribe_create_event()`.
- Valors per defecte via `tribe_events_linked_post_default` i `tribe_events_meta_box_default_vars`.
- Preus: `tribe_events_cost_table` (formulari) i `tribe_get_cost` (visualització).
- Nova metadada: `_lga_preus`, `_lga_copia_de`, `_lga_copia_data`, `_lga_importada`. Nou tipus intern: `lga_plantilla`. Opció: `lga_settings`. Tasca programada: `lga_avisos_diaris`.

## 0.2.1 (27/10/2026)
- Rol **gestor_activitats** amb permís total sobre activitats, llocs i organitzadors: crear, editar les de qualsevol persona, publicar, esborrar i gestionar categories.
- El rol s'actualitza sol en pujar una versió nova del connector (abans només en activar-lo).

## 0.2.0 (27/10/2026)

### Nou
- **Caixa "2. Imatges de l'activitat"** (substitueix "Imatge destacada"):
  - *Imatge principal (cartell)*: és la imatge destacada de sempre (llistats, butlletí, xarxes).
  - *Banner de capçalera*: imatge horitzontal opcional per a la capçalera de la pàgina de l'activitat. Recomanat 1920 × 640 px (3:1).
  - Previsualització del retall i del títol tal com sortirà; avisos si la imatge és massa petita o massa alta.
  - Opcions: part visible (dalt / centre / baix), text sobre el banner (títol, data i lloc / només imatge), mostrar o no el cartell dins la pàgina.
- **Banner al frontend**: capçalera a tota l'amplada amb categoria, títol, data, lloc i preu. Sense banner, la pàgina es veu com abans.
  - S'insereix amb el filtre `tribe_events_before_html` de The Events Calendar.
  - Si el tema usa una plantilla pròpia: codi curt `[lga_banner]` o `lga_the_banner()`.
  - Filtre per a desenvolupadors: `lga_banner_html`. Amplada del text: variable CSS `--lga-banner-max` (per defecte 1100px).
- **Editor endreçat**:
  - Caixes numerades en ordre de feina: 1. Data, hora, lloc i preu · 2. Imatges · 3. Resum curt · 4. Categories.
  - Guia de passos sota el títol, amb enllaços a cada caixa.
  - Caixa lateral "Abans de publicar" que es revisa sola; avís en desar si falta títol, data o imatge principal.
  - Caixes poc usades (camps personalitzats, àlies, autor, comentaris, revisions, etiquetes) amagades per defecte; es poden tornar a mostrar a "Opcions de pantalla". Per al rol gestor_activitats s'eliminen.
  - El "Resum curt" ara és visible per defecte (el fan servir els llistats i el butlletí).

### Correccions
- El connector no arrencava: comprovava el tipus d'entrada `tribe_events` a `plugins_loaded`, abans que The Events Calendar el registri. Ara comprova la classe `Tribe__Events__Main`.
- Comunicació interna: la casella "Fet" es desava a la fila equivocada quan hi havia files sense marcar. Ara cada fila envia el seu valor.

### Dades noves (post meta)
`_lga_banner_id`, `_lga_banner_posicio`, `_lga_banner_text`, `_lga_banner_cartell`.
