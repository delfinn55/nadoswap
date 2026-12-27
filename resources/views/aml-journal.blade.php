<p>Исходное задание — <a href="https://claude.ai/artifact/Qj2jSG8tPtkrCPUbCr2vZ3">«TrustScore спорит с подписью»</a>.
    Ниже — обезличенный журнал исследования. В нём собраны постановка задачи, промпты, адреса запросов и ответы моделей.
    Служебные сообщения, настройки доступа и повторяющиеся вложения опущены.</p>
@php($dialogue = file_get_contents(resource_path('data/aml-dialogue.json')))
<p class="note"><a href="data:application/json;charset=utf-8;base64,{{ base64_encode($dialogue) }}" download="trustscore-dialogue.json">Скачать журнал в JSON</a></p>
@foreach(json_decode($dialogue, true, flags: JSON_THROW_ON_ERROR) as $heading => $message)
    <details>
        <summary>{{ $heading }}</summary>
        <pre>{{ preg_replace('/[ \\t]+$/m', '', $message) }}</pre>
    </details>
@endforeach
<h3>Как проверили ответы</h3>
<p class="method">Три аналитика нашли те же четыре карточки. Но при загрузке HTML не раскрылись разделы OneMoment, а CatChange перенаправил запрос на другой поддомен, который MMA заблокировал.
    Сетевые запросы выполнял MMA по адресам, выбранным каждой моделью. В самом ответе модель видела только полученные фрагменты.
    Поэтому для итоговой таблицы дополнительно открыли в браузере разделы OneMoment об удержании и высоком риске, русские правила CatChange и CrystalMoney. У Metka сверили общий порядок и исключение в разделе High-Risk.
    Решения в таблице учитывают эту дополнительную проверку. Логику расчёта проверили отдельно на сохранённых данных.</p>
<p class="method"><strong>Дополнительная проверка CatChange.</strong> Вопрос аудитора касался отдельных сетей USDC. В редакции от 4 ноября 2026 года
    <a href="https://1.catchange.org/ru/rules/terms/">пункт 4 правил сервиса</a> отсылает к политике AML, а пункт 7 посвящён ответственности сторон.
    В <a href="https://1.catchange.org/ru/rules/aml/">пяти разделах политики AML</a> не нашли отдельных условий для этих сетей.
    В разделе 4 есть право потребовать документы при особо высоком риске. Этого достаточно, чтобы убрать общее обещание. Данных о внутреннем порядке расчёта бонуса по сетям у нас нет.</p>
