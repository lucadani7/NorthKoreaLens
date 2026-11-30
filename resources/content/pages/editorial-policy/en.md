# Editorial policy

This page explains how NK Lens chooses, labels and corrects what it publishes. If something we show does not follow these rules, please tell us.

## Where our content comes from

We use three kinds of sources, and every post shows which one it comes from:

- **Independent newsrooms** that report on North Korea with their own editorial standards.
- **Analysis**: research institutes and specialist outlets.
- **North Korean state media**, such as Rodong Sinmun. These are never presented as news.

The full list is on the [sources](/sources) page. We add a source only after checking that it is a real newsroom or research outlet with a track record.

## Articles from other sites

When we take something from another site:

- **We show** the headline, a short excerpt and the link to the original; for videos, the video itself, from YouTube.
- **We do not copy** whole articles or change their meaning.
- **We remove** from excerpts only advertising and self-promotion, such as links to Patreon or social media.
- **We sometimes add** context, always kept separate, in the note “What the article doesn't say”.

You can read the full story on the site that published it.

Some authors don't allow their videos to be played on other websites. In that case the video won't start here: we tell you so and show you the “Watch on YouTube” button, which opens it on YouTube.

## How we handle propaganda

North Korean state media show how the regime wants to be seen, not what is really happening. That is why we publish them only like this:

- **Separately:** every post from state media sits in the Propaganda section and has a red border and label, wherever it appears.
- **Checked:** articles from Rodong Sinmun come in as drafts and appear on the site only after the team has seen them.
- **Briefly:** we show only the headline and a short excerpt with the facts, never whole articles. When an article has no facts at all, we say so instead.
- **With the techniques named:** a box lists the propaganda techniques found in the text, such as the personality cult, each with a short explanation.
- **With context:** when we can, the note “What the article doesn't say” adds what the original leaves out.
- **With a different question for AI:** your assistant is asked to explain the message and the propaganda techniques, not to take them as facts.
- **Without links in South Korea:** the details are below, under “For readers in South Korea”.

We publish propaganda with the label on it, so that you can recognize it elsewhere too.

### RodongSinmunUnspun

To make the editors' work easier, the creator of NK Lens built a separate service, [RodongSinmunUnspun](https://github.com/lucadani7/RodongSinmunUnspun), whose code is public. For every new Rodong Sinmun article, it:

- reads the original and splits it into sentences;
- keeps the sentences with facts (who, what, where, when) and sets aside the praise for the leaders and the Party;
- names the propaganda techniques it finds;
- suggests a draft of the note “What the article doesn't say”.

Nothing it suggests reaches the site by itself: an editor reads the proposal, checks it, adds sources and decides. When the Rodong Sinmun site loads too slowly for the text to be read, we tell you so and try again later.

**Why not simply an AI chatbot?**

- **It does not make things up.** The excerpt is made only of whole sentences from the original; the service never writes new ones. A chatbot can invent facts, even in a summary.
- **Propaganda cannot sway it.** A chatbot can take instructions from the very text it summarizes, and a text written to persuade can influence it. The service only sorts sentences.
- **It is predictable.** The same version always gives the same article the same result, and its code is public, so anyone can see how it decides.
- **It stays with us.** It runs next to NK Lens, on our own server: the articles are not sent to another company, and analyzing one costs nothing extra.

Its limits: it judges by words and patterns, so it can be wrong, and its draft note is generic and has no sources. That is why an editor always has the last word.

## For readers in South Korea

South Korea blocks around 60 North Korean websites, including those of Rodong Sinmun and the Korean Central News Agency, under its Information and Communications Network Act. If you visit NK Lens from South Korea:

- you still see the headlines, excerpts and our notes on North Korean state media;
- we do not link to North Korean websites or show images hosted on them, and we tell you so where a link would be;
- links to every other site, such as independent newsrooms, work as usual.

We know your country only from your internet connection, which tells us the country and nothing more, and we do not store it.

Since December 30, 2025, the printed Rodong Sinmun can be read in South Korea without special permission, in libraries such as the North Korea Information Center at the National Library of Korea in Seoul. If the law on North Korean websites changes, we will update this rule.

## Our own posts

Posts written by the NK Lens team are marked as ours. We say where our information comes from and, when something is uncertain or unconfirmed, we say so plainly.

## Listening to articles

Posts written by the NK Lens team also come in an audio version, in every language they are published in.

### Why we do it

So that readers who find the screen hard to read, for example blind or partially sighted people or people with dyslexia, can follow the story too, and so that anyone can listen on the go.

### Which posts have audio

- **Posts by the NK Lens team:** yes, in every language.
- **Articles from other sites:** no. We show only their title and summary, and the text belongs to them. Some of these sources publish videos on YouTube, which we show on their posts; others offer audio only to their subscribers.
- **Rodong Sinmun:** no. Rodong Sinmun has no audio version at all, and we don't want to make one either: read aloud by a warm, friendly voice, propaganda would sound like an advertisement for itself. In Pyongyang, an official announcer reads it with more pathos than Google ever could anyway.

### What you hear

- the title, the epigraph if there is one, and the text;
- tables, read row by row;
- when a post quotes vulgar language, a short warning first.

### How the audio is made

- **The text** is read by synthetic voices from Google Cloud Text-to-Speech, a fixed voice for each language.
- **Epigraphs** are recited in their own language by Google's Gemini-TTS, with the rhythm of a verse.
- No narrator records the articles: all the audio is generated by a computer.

### Your privacy

The audio is created once, on our server, when a post is published or changed, and saved as an ordinary MP3 file. When you press play, you listen to that file from NK Lens, so Google never learns who is listening.

## Search

The search bar finds published articles and posts in NK Lens's archive. It searches real material from the archive, not chatbot answers. NK Lens does not generate answers or other text in its name through search. We do not save search queries or search history in our database.

## Artificial intelligence

### How we use AI

- **Drafting:** the curiosities and their translations are written with the help of an AI assistant, starting from sources we have read. For the texts we write, we prefer Claude, by Anthropic; you can use any assistant you like (see below).
- **Checking:** a person reads every text before it appears on the site.
- **Sources:** they are listed under every text, so that you can check them too.
- **Exceptions:** we do not use AI on content from sources that do not allow it, such as the South Korean news agency Yonhap, and we say so on their posts.

### Ask your own AI assistant

On every post you can ask any AI assistant you like to explain the story. ChatGPT, Claude and Perplexity open directly, with the question already written. For any other, such as Gemini, Copilot, DeepSeek or Le Chat, you copy the question with one click and paste it into the chat. Everything happens in your own account: NK Lens sends nothing to the assistant and sees nothing of the conversation. We do not show these buttons on Yonhap posts.

We write only the first question, the one you see before you send it. Everything you ask after that, and what the assistant answers, is between you and the assistant, and is your responsibility, not NK Lens's.

### Why NK Lens has no AI of its own

Some news sites have built their own chatbot. We chose not to, for four reasons:

- **Your questions stay yours.** If NK Lens ran its own AI, every question you ask about North Korea would pass through our servers. With your own assistant, we see neither the questions nor the answers.
- **An answer in our name would have to be checked.** We put a source behind everything we publish. An AI can make mistakes, invent facts or be tricked into repeating propaganda, and an “NK Lens AI” would present all of that as ours. With your own assistant, it is clear that the answer comes from it, not from our team.
- **Every answer costs money.** We do not sell advertising or data about our readers, and we would rather spend what we have on our content.
- **You choose whom you trust.** You use the assistant you already know, in your language, and you see exactly what we ask it: the question is written out before you send it.

The downside: you leave NK Lens to read the answer, and its quality depends on the assistant you choose. We think that is a fair price for privacy and honesty.

## Protecting people

Some of the people who speak about North Korea put themselves or their families at risk. We do not publish details that could identify a defector or their relatives without their consent. Profiles on NK Lens can use a pseudonym, and we do not show readers' locations.

## Languages and conventions

Every article on NK Lens is published in 13 languages. Some rules apply to all of them, and each language has a few of its own.

### In every language

- We never write just “Korea” for one of the two countries: we say North Korea or South Korea, and the Korean Peninsula for the whole. “Korea” on its own means only the country before the division of 1948, for example Korea under Japanese rule. Proper names keep their usual form, such as the Korean War or the Workers' Party of Korea.
- Korean names are written without hyphens, in the form each language already uses: Kim Il Sung, Kim Jong Il, Kim Jong Un.
- Centuries are written in Arabic numerals, never Roman ones.
- Words are never split into syllables at the end of a line: a word that doesn't fit moves to the next line whole, and so does a word with a hyphen.
- Every claim has a source, listed under the article.

### Language by language

- **English:** American English, in spelling (color, recognize) and dates (July 27, 1953). One exception: football, not soccer (see below).
- **Română:** Phenian; Peninsula Coreeană; we address the reader as “tu”; “Isus”, without “Hristos” or “Cristos”, so as not to choose between the Orthodox, Catholic and other traditions.
- **한국어:** the South Korean standard (북한, 남한); North Korean institutions keep their own spelling, such as 로동신문.
- **Deutsch:** “du”; Pjöngjang; “Kollektivschuld” instead of “Sippenhaft”; and two words we never use (see below).
- **Français:** “vous”.
- **Español:** “tú”; Pionyang; “compañeros”, not “camaradas”.
- **Italiano:** “tu”.
- **Português:** Brazilian Portuguese, with “você”; “companheiros”, not “camaradas”.
- **Türkçe:** “sen”; Korean names that begin with I take the dotted İ, as Turkish readers expect: Kim İl Sung, Kim Jong İl.
- **Norsk:** Bokmål, with “du”.
- **Русский:** “вы”; Ким Ир Сен, Ким Чен Ир, Ким Чен Ын; «Нодон синмун».
- **Українська:** “ви”; Кім Ір Сен, Кім Чен Ір, Кім Чен Ин; «Нодон синмун».
- **Magyar:** “te”; Phenjan; Kim Ir Szen, Kim Dzsong Il, Kim Dzsong Un; Rodong Szinmun.

### Football, not soccer

There is one exception: we write **football**, not soccer. NK Lens is written for readers around the world, and almost everywhere the game is called football; so do the bodies that organize it, FIFA and the Asian Football Confederation, which North Korea's team plays in. In American English, "football" usually means a different game, so when we mean American football we say so.

### Two words we avoid in German

A note on German: if you read NK Lens in German, there are two words you will not find anywhere:

- **“Führer”**, because it calls to mind Adolf Hitler, the Nazi dictator. For the Kims we use “Machthaber” (“those who hold power”) instead, and the Leaders topic is called “Staatsführung” (“state leadership”).
- **“Anschluss”**, because it recalls the annexation of Austria by Nazi Germany in 1938. For Japan's annexation of Korea we write “Annexion”.

## Corrections

When we get something wrong, we correct it and say what we changed. If you spot a mistake, please tell us; a contact address will appear here soon.

_Last updated: November 30, 2026._
