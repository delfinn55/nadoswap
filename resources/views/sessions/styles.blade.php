@push('styles')
<style>
    :root{--heading:#152f2c;--text:#223d37;--accent:#006c55;--accent-hover:#044337;--muted:#516662;--border:#d9dfd9;--surface-alt:#e8eee9;--code-bg:#e5eee9}
    .container{max-width:1220px}
    .research{max-width:1000px;margin:12px auto 48px}
    .research a{text-underline-offset:3px}
    .heading,.tools,.topics,.meta{display:flex;align-items:center;flex-wrap:wrap;gap:12px}
    .heading{justify-content:space-between;margin:20px 0 12px}
    .heading h1{font:normal clamp(32px,4vw,52px)/1.1 var(--font-serif);letter-spacing:-.035em;margin:0;flex:1 1 450px}
    .download{background:var(--accent);color:white;padding:12px 20px;border-radius:10px;text-decoration:none;font-weight:600}
    .download:hover{background:var(--accent-hover);color:white}
    .meta,.desc{color:var(--muted);font-size:14px;overflow-wrap:anywhere}
    .tools{margin:24px 0 16px}
    .tools input{flex:1 1 230px;min-width:0;min-height:46px;background:var(--surface);color:var(--heading);border:1px solid #9db7ab;border-radius:8px;padding:10px 14px;font:inherit;line-height:1.4}
    .tools select{flex:0 1 200px;background-color:var(--surface)}
    @media(max-width:520px){.tools select{flex-basis:100%}}
    .entry{display:grid;grid-template-columns:155px 1fr;gap:20px;padding:22px 0;border-top:1px solid var(--border)}
    .entry[hidden]{display:none}
    .entry h2{margin:0;font:650 20px/1.3 var(--font-sans)}
    .entry h2 a{color:var(--heading);text-decoration:none}
    .entry h2 a:hover{text-decoration:underline}
    .tag{display:inline-block;padding:4px 10px;border-radius:6px;background:#dceee5;color:#005943;font-weight:650;font-size:13px}
    .tag[data-source="Claude Code"]{background:#f7e7dd;color:#883f23}
    .tag[data-source="Antigravity"]{background:#e7e8fa;color:#41488a}
    .topics{margin-top:12px;gap:7px}
    .topics a{border:1px solid #ced9d4;padding:5px 10px;border-radius:8px;font-size:14px;text-decoration:none;background:white}
    .topics a:hover{border-color:var(--accent)}
    .chapter{font:600 16px var(--font-sans);text-align:center;margin:36px 0 18px;scroll-margin-top:90px}
    .chapter:target{color:var(--accent);text-decoration:underline;text-underline-offset:6px}
    .bubble{border-radius:16px 16px 16px 3px;margin:14px 0;padding:18px 22px;background:white;border:1px solid var(--border);width:fit-content;max-width:89%;overflow-wrap:anywhere;line-height:1.6}
    .bubble.user{margin-left:auto;background:#e0f0e8;border-color:#c8e2d4;border-radius:16px 16px 3px 16px;max-width:80%}
    .speaker{font-size:13px;font-weight:700;color:var(--accent);margin-bottom:6px}
    .bubble p{margin:8px 0}
    .bubble :last-child{margin-bottom:0}
    .bubble :is(h1,h2,h3,h4){font:650 17px/1.35 var(--font-sans);margin:16px 0 8px}
    .bubble pre,.bubble table{display:block;overflow:auto;max-width:100%;background:#f4f7f5;border-radius:8px;padding:12px;border-collapse:collapse}
    .bubble pre code{padding:0;background:none}
    .bubble td,.bubble th{padding:6px 10px;border:1px solid var(--border);min-width:100px;vertical-align:top}
    .bubble blockquote{margin:10px 0;padding-left:12px;border-left:3px solid #7bad9c}
    .bubble ul,.bubble ol{padding-left:22px}
    .bubble img{display:none}
    .research :focus-visible{outline:3px solid #148764;outline-offset:3px}
    @media(max-width:800px){
        .entry{grid-template-columns:1fr;gap:8px}.bubble,.bubble.user{padding:14px;max-width:94%}
        .entry .desc{display:inline;margin-left:8px}
    }
</style>
@endpush
