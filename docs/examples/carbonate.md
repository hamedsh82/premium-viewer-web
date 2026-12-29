# شیمی آب | تعادل کربنات‌ها

**چرا با حل شدن کربن دی‌اکسید، آب اسیدی‌تر می‌شود؟**

```mermaid
flowchart LR
 A["کربن دی‌اکسید محلول"] <--> B["اسید کربنیک"]
 B <--> C["بی‌کربنات"]
 C <--> D["کربنات"]
 style A fill:#dbeafe,stroke:#60a5fa,color:#143568
 style B fill:#ccfbf1,stroke:#14b8a6,color:#134e4a
 style C fill:#fef3c7,stroke:#f59e0b,color:#78350f
 style D fill:#ffe4e6,stroke:#fb7185,color:#881337
```

## واکنش‌های تعادلی

$$
\begin{aligned}
\mathrm{CO_2 + H_2O} &\rightleftharpoons \mathrm{H_2CO_3} \\
\mathrm{H_2CO_3 + H_2O} &\rightleftharpoons \mathrm{HCO_3^- + H_3O^+} \\
\mathrm{HCO_3^- + H_2O} &\rightleftharpoons \mathrm{CO_3^{2-} + H_3O^+}
\end{aligned}
$$

## محاسبهٔ اسیدیته

اگر غلظت یون هیدرونیوم در محلول رقیق برابر یک میکرومول بر لیتر باشد، داریم:

$$
\mathrm{pH} \approx -\log_{10}(10^{-6}) = \boxed{6}
$$

> با ده برابر شدن غلظت هیدرونیوم، پی‌اچ یک واحد کاهش می‌یابد.

## تعادل در آب | نمودار توزیع

سهم تقریبی هر گونه از کل کربن معدنی محلول در آب شیرین در دمای **۲۵ درجهٔ سلسیوس**:

```mermaid
xychart-beta
    x-axis "pH" [4, 5, 6, 7, 8, 9, 10, 11, 12]
    y-axis "Fraction (%)" 0 --> 100
    line [100, 96, 69, 18, 2, 0, 0, 0, 0]
    line [0, 4, 31, 82, 97, 95, 68, 18, 2]
    line [0, 0, 0, 0, 1, 5, 32, 82, 98]
```

| گونه | شکل منحنی | بازهٔ غالب |
| --- | --- | --- |
| کربن دی‌اکسید محلول و اسید کربنیک | نزولی | کمتر از ۶٫۳۵ |
| بی‌کربنات | زنگوله‌ای | ۶٫۳۵ تا ۱۰٫۳۳ |
| کربنات | صعودی | بیشتر از ۱۰٫۳۳ |

$$
\frac{[\mathrm{CO_3^{2-}}]}{[\mathrm{HCO_3^-}]} \approx 10^{\mathrm{pH}-10.33}
$$
