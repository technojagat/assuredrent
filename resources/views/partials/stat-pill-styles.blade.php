        /* add/update by tanmay das 03-08-26: overview pill tiles (tenant + landlord sections) */
        .stat-pill {
            display: block;
            border: 2px dashed #7B1E1E;
            border-radius: 10px;
            padding: .85rem 1rem;
            height: 100%;
            font-weight: 700;
            transition: transform .1s ease, box-shadow .1s ease;
        }

        a.stat-pill:hover,
        a.stat-pill:focus {
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(0, 0, 0, .15);
            text-decoration: none;
        }

        .stat-pill .stat-pill-count {
            font-size: 2.5rem;
        }

        /* add/update by tanmay das 14-10-26 */
        .stat-pill .stat-pill-sub {
            font-size: 12px;
            margin-top: 2px;
        }

        .stat-pill .stat-pill-label {
            font-weight: 600;
        }

        .stat-pill-yellow {
            background: #FFD54F;
            color: #1f2937;
        }

        .stat-pill-yellow .stat-pill-count {
            color: #111827;
        }

        a.stat-pill-yellow:hover,
        a.stat-pill-yellow:focus {
            color: #1f2937;
        }

        /* add/update by tanmay das 03-08-26 */
        .stat-pill-purple {
            background: #8B7EC8;
            color: #ffffff;
        }

        .stat-pill-purple .stat-pill-count {
            color: #ffffff;
        }

        a.stat-pill-purple:hover,
        a.stat-pill-purple:focus {
            color: #ffffff;
        }

        /* add/update by tanmay das 14-10-26: pending count above 0 -- white on red, because red
           text on the purple pill would be unreadable (about 1.1:1 contrast) */
        .stat-pill .stat-pill-alert {
            display: inline-block;
            background: #c62828;
            color: #ffffff;
            border-radius: .4rem;
            padding: 0 .5rem;
            line-height: 1.2;
        }

        /* add/update by tanmay das 03-08-26: "Admin -- Dashboard" overview tiles -- inline text style
       (label + inline bold figure) rather than the big-number-on-top layout used by the other two
       pill sections, matching the design reference. */
        .stat-pill-olive {
            background: #5B6E2F;
            color: #ffffff;
            display: block;
            font-weight: 400;
            line-height: 1.35;
        }

        .stat-pill-olive .stat-pill-big {
            font-size: 1.15rem;
            font-weight: 800;
        }

        .stat-pill-olive .stat-pill-sub {
            display: block;
            font-size: .72rem;
            opacity: .85;
            margin-top: 2px;
        }

        a.stat-pill-olive:hover,
        a.stat-pill-olive:focus {
            color: #ffffff;
            opacity: .92;
            text-decoration: none;
        }

        /* add/update by tanmay das 19-10-26: Admin - Dashboard cards all the same height and width. A flex .row sizes
           each row to its own tallest card (146px vs 95px at 1440); a grid with grid-auto-rows:1fr makes every row as
           tall as the tallest one, at every width. Column counts match the cards' col-lg-2 / col-md-4 / col-sm-6. */
        .admin-overview-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr); /* minmax(0,…): a long word can't widen its column */
            grid-auto-rows: 1fr;
        }
        .admin-overview-row .stat-pill { overflow-wrap: anywhere; }
        /* the olive style is font-weight 400; keep the big count bold like the other sections' cards */
        .stat-pill-olive .stat-pill-count { font-weight: 700; }
        .admin-overview-row > [class*="col-"] {
            max-width: none;
            width: auto;
        }
        @media (min-width: 576px) { .admin-overview-row { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (min-width: 768px) { .admin-overview-row { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (min-width: 992px) { .admin-overview-row { grid-template-columns: repeat(6, minmax(0, 1fr)); } }
