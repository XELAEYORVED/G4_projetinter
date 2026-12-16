```mermaid
flowchart LR
    U1[Utilisateurs Accueil] --> GG_acc
    U2[Utilisateurs Assemblage] --> GG_ass
    U3[Utilisateurs Reserve] --> GG_res
    U4[Comptes Admin] --> GG_adm
    GG_acc --> GL_acc_r
    GG_ass --> GL_ass_rw
    GG_adm --> GL_adm_rw
    GL_acc_r -->|Lecture| D[Fiches de fabrication]
    GL_ass_rw -->|Modification| D
    GL_adm_rw -->|Modification| D
```
