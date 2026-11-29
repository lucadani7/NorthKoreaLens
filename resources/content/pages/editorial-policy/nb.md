# Redaksjonelle retningslinjer

Denne siden forklarer hvordan NK Lens velger, merker og retter det vi publiserer. Hvis noe vi viser ikke følger disse reglene, si fra til oss.

## Hvor innholdet vårt kommer fra

Vi bruker tre typer kilder, og hvert innlegg viser hvilken det kommer fra:

- **Uavhengige redaksjoner** som dekker Nord-Korea etter egne redaksjonelle standarder.
- **Analyse**: forskningsinstitutter og fagmedier.
- **Nordkoreanske statsmedier**, som Rodong Sinmun. De presenteres aldri som nyheter.

Hele listen står på siden [Kilder](/sources). Vi legger bare til en kilde etter å ha sjekket at det er en ekte redaksjon eller et ekte forskningsmiljø med dokumentert arbeid bak seg.

## Artikler fra andre nettsteder

Når vi henter noe fra andre nettsteder:

- **Vi viser** overskriften, et kort utdrag og lenken til originalen; for videoer selve videoen, fra YouTube.
- **Vi kopierer ikke** hele artikler og endrer ikke meningen deres.
- **Vi fjerner** fra utdragene bare reklame og selvpromotering, som lenker til Patreon eller sosiale medier.
- **Vi legger** noen ganger til kontekst, alltid adskilt, i notatet «Det artikkelen ikke sier».

Hele saken leser du på nettstedet som publiserte den.

Noen opphavspersoner tillater ikke at videoene deres spilles av på andre nettsteder. Da starter ikke videoen hos oss: Vi sier fra og viser deg knappen «Se på YouTube», som åpner den på YouTube.

## Slik håndterer vi propaganda

Nordkoreanske statsmedier viser hvordan regimet vil bli sett, ikke hva som faktisk skjer. Derfor publiserer vi dem bare slik:

- **Adskilt:** Alle innlegg fra statsmedier står i seksjonen Propaganda og har rød ramme og rød merkelapp, uansett hvor de vises.
- **Kontrollert:** Artikler fra Rodong Sinmun kommer inn som utkast og vises på nettstedet først når teamet har sett dem.
- **Kort:** Vi viser bare overskriften og et kort utdrag med fakta, aldri hele artikler. Når en artikkel ikke inneholder noen fakta, sier vi det i stedet.
- **Med teknikkene navngitt:** En boks viser propagandateknikkene som er funnet i teksten, for eksempel personkult, hver med en kort forklaring.
- **Med kontekst:** Når vi kan, legger notatet «Det artikkelen ikke sier» til det originalen utelater.
- **Med et annet spørsmål til KI:** Assistenten din blir bedt om å forklare budskapet og propagandateknikkene, ikke om å ta dem som fakta.
- **Uten lenker i Sør-Korea:** Detaljene står lenger ned, under «For lesere i Sør-Korea».

Vi publiserer propaganda med merkelappen på: så du kjenner den igjen andre steder også.

### RodongSinmunUnspun

For å gjøre arbeidet lettere for redaksjonen har skaperen av NK Lens laget en egen tjeneste, [RodongSinmunUnspun](https://github.com/lucadani7/RodongSinmunUnspun), med åpen kildekode. For hver nye artikkel fra Rodong Sinmun gjør tjenesten dette:

- leser originalen og deler den opp i setninger;
- beholder setningene med fakta (hvem, hva, hvor, når) og legger lovprisningen av lederne og partiet til side;
- navngir propagandateknikkene den finner;
- foreslår et utkast til notatet «Det artikkelen ikke sier».

Ingenting den foreslår, havner av seg selv på nettstedet: Noen i redaksjonen leser forslaget, kontrollerer det, legger til kilder og bestemmer. Når nettstedet til Rodong Sinmun laster så sakte at teksten ikke kan leses, sier vi fra og prøver igjen senere.

**Hvorfor ikke bare en KI-chatbot?**

- **Den finner ikke på noe.** Utdraget består bare av hele setninger fra originalen; tjenesten skriver aldri nye. En chatbot kan finne på fakta, selv i et sammendrag.
- **Propaganda kan ikke påvirke den.** En chatbot kan oppfatte selve teksten den oppsummerer, som instruksjoner, og en tekst skrevet for å overtale kan påvirke den. Tjenesten sorterer bare setninger.
- **Den er forutsigbar.** Samme versjon gir alltid samme resultat for samme artikkel, og koden er åpen: Alle kan se hvordan den avgjør.
- **Den blir hos oss.** Den kjører ved siden av NK Lens, på vår egen server: Artiklene sendes ikke til noe annet selskap, og hver analyse koster ingenting ekstra.

Begrensningene: Den vurderer ut fra ord og mønstre, så den kan ta feil, og utkastet til notat er generelt og har ingen kilder. Derfor har alltid noen i redaksjonen det siste ordet.

## For lesere i Sør-Korea

Sør-Korea blokkerer rundt 60 nordkoreanske nettsteder, blant dem nettstedene til Rodong Sinmun og Koreas sentrale nyhetsbyrå (KCNA), med hjemmel i landets lov om informasjons- og kommunikasjonsnett. Hvis du besøker NK Lens fra Sør-Korea:

- ser du fortsatt overskriftene, utdragene og merknadene våre om nordkoreanske statsmedier;
- lenker vi ikke til nordkoreanske nettsteder og viser ikke bilder som ligger der, og vi sier fra der det ellers ville vært en lenke;
- virker lenker til alle andre nettsteder, som uavhengige redaksjoner, som vanlig.

Vi kjenner landet ditt bare fra internettforbindelsen din, som forteller oss landet og ikke noe mer, og vi lagrer det ikke.

Siden 30. desember 2025 har den trykte utgaven av Rodong Sinmun kunnet leses i Sør-Korea uten særskilt tillatelse, på bibliotek som Nord-Korea-informasjonssenteret ved Koreas nasjonalbibliotek i Seoul. Hvis loven om nordkoreanske nettsteder endres, oppdaterer vi denne regelen.

## Våre egne innlegg

Innlegg skrevet av NK Lens-teamet er merket som våre. Vi sier hvor opplysningene kommer fra, og når noe er usikkert eller ubekreftet, sier vi det rett ut.

Om tysk: Leser du NK Lens på tysk, er det to ord du ikke finner noe sted:

- **«Führer»**, fordi det minner om Adolf Hitler, den nazistiske diktatoren. Om Kim-familien bruker vi i stedet «Machthaber» («de som har makten»), og temaet Ledere heter «Staatsführung» («statsledelse»).
- **«Anschluss»**, fordi det minner om Nazi-Tysklands anneksjon av Østerrike i 1938. Om Japans annektering av Korea skriver vi «Annexion».

## Søk

Søkefeltet finner publiserte artikler og innlegg i NK Lens-arkivet. Det søker i faktisk innhold fra arkivet, ikke chatbot-svar. NK Lens genererer ikke svar eller annen tekst på egne vegne gjennom søket. Vi lagrer verken søk eller søkehistorikk i databasen.

## Kunstig intelligens

### Slik bruker vi KI

- **Skriving:** Kuriositetene og oversettelsene av dem skrives med hjelp fra en KI-assistent, med utgangspunkt i kilder vi har lest. For tekstene vi skriver, foretrekker vi Claude, fra Anthropic; du kan bruke hvilken assistent du vil (se nedenfor).
- **Kontroll:** Et menneske leser hver tekst før den kommer på nettstedet.
- **Kilder:** De står under hver tekst, så du kan sjekke dem selv.
- **Unntak:** Vi bruker ikke KI på innhold fra kilder som ikke tillater det, som det sørkoreanske nyhetsbyrået Yonhap, og vi sier fra om det på innleggene deres.

### Spør din egen KI-assistent

På hvert innlegg kan du be hvilken som helst KI-assistent om å forklare saken. ChatGPT, Claude og Perplexity åpnes direkte, med spørsmålet ferdig skrevet. For alle andre, som Gemini, Copilot, DeepSeek eller Le Chat, kopierer du spørsmålet med ett klikk og limer det inn i chatten. Alt skjer i din egen konto: NK Lens sender ingenting til assistenten og ser ingenting av samtalen. På innlegg fra Yonhap viser vi ikke disse knappene.

Vi skriver bare det første spørsmålet, det du ser før du sender det. Alt du spør om etterpå, og det assistenten svarer, er mellom deg og assistenten og ditt ansvar, ikke NK Lens' ansvar.

### Hvorfor NK Lens ikke har sin egen KI

Noen nyhetsnettsteder har laget sin egen chatbot. Vi har valgt å la være, av fire grunner:

- **Spørsmålene dine forblir dine.** Hvis NK Lens hadde sin egen KI, ville alle spørsmål du stiller om Nord-Korea gått gjennom serverne våre. Med din egen assistent ser vi verken spørsmålene eller svarene.
- **Et svar i vårt navn måtte vært kontrollert.** Vi oppgir en kilde for alt vi publiserer. En KI kan ta feil, finne på fakta eller bli lurt til å gjenta propaganda, og en «NK Lens-KI» ville framstilt alt dette som vårt. Med din egen assistent er det tydelig at svaret kommer fra den, ikke fra oss.
- **Hvert svar koster penger.** Vi selger verken reklame eller data om leserne våre, og vil heller bruke det vi har på innholdet.
- **Du velger hvem du stoler på.** Du bruker assistenten du allerede kjenner, på ditt språk, og ser nøyaktig hva vi spør den om: Spørsmålet står skrevet før du sender det.

Ulempen: Du forlater NK Lens for å lese svaret, og kvaliteten avhenger av assistenten du velger. Vi mener det er en rimelig pris for personvern og ærlighet.

## Beskyttelse av mennesker

Noen av dem som snakker om Nord-Korea, setter seg selv eller familien sin i fare. Vi publiserer ikke opplysninger som kan identifisere en avhopper eller slektningene deres uten samtykke. Profiler på NK Lens kan bruke et pseudonym, og vi viser ikke hvor leserne befinner seg.

## Rettelser

Når vi tar feil, retter vi det og sier hva vi har endret. Hvis du ser en feil, si fra til oss; en kontaktadresse kommer snart her.

_Sist oppdatert: 29. november 2026._
