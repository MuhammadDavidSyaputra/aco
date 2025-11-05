import pandas as pd
import matplotlib.pyplot as plt
import numpy as np

# load data (ganti path jika perlu)
df = pd.read_csv('results.csv')

# 1) Grafik konvergensi (best_distance)
plt.figure(figsize=(8,5))
plt.plot(df['iteration'], df['best_distance'], marker='o', linewidth=2)
plt.title('Grafik Konvergensi ACO (Best Distance per Iterasi)')
plt.xlabel('Iterasi')
plt.ylabel('Jarak Terbaik')
plt.grid(True)
plt.tight_layout()
plt.savefig('konvergensi_best.png', dpi=300)
plt.show()

# 2) Best vs Average
plt.figure(figsize=(8,5))
plt.plot(df['iteration'], df['best_distance'], label='Best', marker='o')
if 'avg_distance' in df.columns:
    plt.plot(df['iteration'], df['avg_distance'], label='Average', marker='s')
plt.title('Best vs Average Distance per Iterasi')
plt.xlabel('Iterasi')
plt.ylabel('Jarak')
plt.legend()
plt.grid(True)
plt.tight_layout()
plt.savefig('best_vs_avg.png', dpi=300)
plt.show()

# 3) Jika ada beberapa run: compute mean ± std (format: results_runX.csv atau single CSV dengan coluna run)
# contoh bila file memiliki kolom 'run' (opsional)
if 'run' in df.columns:
    # pivot untuk mendapat best_distance per iterasi per run
    pivot = df.pivot(index='iteration', columns='run', values='best_distance')
    mean = pivot.mean(axis=1)
    std = pivot.std(axis=1)

    plt.figure(figsize=(8,5))
    it = mean.index
    plt.plot(it, mean, label='Mean Best', linewidth=2)
    plt.fill_between(it, mean-std, mean+std, alpha=0.3, label='Mean ± Std')
    plt.title('Mean ± Std of Best Distance across Runs')
    plt.xlabel('Iterasi')
    plt.ylabel('Jarak')
    plt.legend()
    plt.grid(True)
    plt.tight_layout()
    plt.savefig('mean_std_runs.png', dpi=300)
    plt.show()
