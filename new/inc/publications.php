<?php
// Books, pamphlets and stickers, moved from the old publication.html.
// Each row: language, kind, cover (in assets/img/pubs), title ('' = use the kind
// and language), Amazon link, file under /images/publication.
// To add one: put the PDF in images/publication/<language>/, a cover in
// new/assets/img/pubs/, and add a row here.

const PUB_LANGS = [
    'ta' => 'தமிழ்', 'en' => 'English', 'hi' => 'हिन्दी', 'te' => 'తెలుగు', 'kn' => 'ಕನ್ನಡ',
    'gu' => 'ગુજરાતી', 'ne' => 'नेपाली', 'ml' => 'മലയാളം', 'bn' => 'বাংলা',
];

const AMAZON_GVN = 'https://amzn.in/d/06rttFPD';

function publications() {
    $p = '/images/publication/';
    return [
        ['ta', 'book', 'ta-gvn', 'God Is Very Near – Feel Him Through Chanting Mantra and Manasika Pooja', AMAZON_GVN, ''],
        ['ta', 'book', 'ta-1', 'ஆன்மிக நூல் – தியானத்தின் முதற்படி', '', $p . 'tamil/Dhiyanathin-Mutharpadi.pdf'],
        ['ta', 'book', 'ta-2', 'தெய்வீக சிந்தையும் தியான முன்னேற்றமும்', '', $p . 'tamil/1.pdf'],
        ['ta', 'book', 'ta-3', 'நற்பலன்கள் தரும் கொங்கு வாக்கும் மரபுக் கோயில்களும்', '', $p . 'tamil/3.pdf'],
        ['en', 'book', 'en-gvn', 'God Is Very Near – Feel Him Through Chanting Mantra and Manasika Pooja', AMAZON_GVN, ''],
        ['en', 'pamphlet', 'en-1', '', '', $p . 'english/1.pdf'],
        ['en', 'pamphlet', 'en-2', '', '', $p . 'english/2.pdf'],
        ['hi', 'book', 'hi-gvn', 'भगवान हमारे भीतर ही है!', '', ''],
        ['hi', 'book', 'hi-1', '', '', $p . 'hindi/book/1.pdf'],
        ['hi', 'book', 'hi-2', '', '', $p . 'hindi/book/2.pdf'],
        ['hi', 'book', 'hi-3', '', '', $p . 'hindi/book/3.pdf'],
        ['hi', 'book', 'hi-4', '', '', $p . 'hindi/book/4.pdf'],
        ['hi', 'pamphlet', 'hi-p1', '', '', $p . 'hindi/pam/1.pdf'],
        ['hi', 'pamphlet', 'hi-p2', '', '', $p . 'hindi/pam/2.pdf'],
        ['hi', 'school', 'hi-s1', '', '', $p . 'hindi/sch/1.pdf'],
        ['te', 'book', 'te-gvn', 'God Is Very Near – Feel Him Through Chanting Mantra and Manasika Pooja', AMAZON_GVN, ''],
        ['te', 'book', 'te-1', '', '', $p . 'telugu/book/blue.pdf'],
        ['te', 'book', 'te-2', '', '', $p . 'telugu/book/yellow.pdf'],
        ['te', 'pamphlet', 'te-p1', '', '', $p . 'telugu/pam/1.jpg'],
        ['te', 'pamphlet', 'te-p2', '', '', $p . 'telugu/pam/2.jpg'],
        ['te', 'pamphlet', 'te-p3', '', '', $p . 'telugu/pam/3.pdf'],
        ['te', 'pamphlet', 'te-p4', '', '', $p . 'telugu/pam/4.pdf'],
        ['te', 'sticker', 'te-b1', '', '', $p . 'telugu/bus/1.jpg'],
        ['kn', 'pamphlet', 'kn-p1', '', '', $p . 'kannada/pam/1.pdf'],
        ['kn', 'pamphlet', 'kn-p2', '', '', $p . 'kannada/pam/2.pdf'],
        ['gu', 'pamphlet', 'gu-p1', '', '', $p . 'gujarati/pam/1.pdf'],
        ['ne', 'pamphlet', 'ne-p1', '', '', $p . 'nepali/pam/1.pdf'],
        ['ne', 'sticker', 'ne-b1', '', '', $p . 'nepali/bus/1.pdf'],
        ['ml', 'card', 'ml-c1', '', '', $p . 'malayalam/poc/1.pdf'],
        ['bn', 'pamphlet', 'bn-p1', '', '', $p . 'bengali/pam/DailyPrayer-Bengali.pdf'],
    ];
}
